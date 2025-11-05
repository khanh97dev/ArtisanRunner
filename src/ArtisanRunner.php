<?php

namespace ArtisanRunner;

use Symfony\Component\Process\Process;

class ArtisanRunner
{
    protected array $commands;
    protected int $terminalWidth;
    public int $padding = 3;

    public function __construct(array $commands)
    {
        $this->commands = $commands;
        $this->terminalWidth = $this->getTerminalWidth();
    }

    public function runAll(): void
    {
        $processes = [];
        $outputs = [];

        // Initialize output arrays for each command
        foreach ($this->commands as $cmd) {
            $outputs[$cmd] = [];
        }

        // Start all processes
        foreach ($this->commands as $cmd) {
            $process = Process::fromShellCommandline($cmd);
            $process->start();
            $processes[$cmd] = $process;
        }

        // Display initial table
        $this->clearScreen();
        $this->displayTable($processes, $outputs);

        // Monitor processes in real-time
        $running = true;
        while ($running) {
            $running = false;

            foreach ($processes as $cmd => $process) {
                if ($process->isRunning()) {
                    $running = true;

                    // Capture incremental output
                    $newOutput = $process->getIncrementalOutput();
                    if ($newOutput) {
                        $outputs[$cmd][] = $newOutput;
                    }
                } else {
                    // Capture any remaining output
                    $newOutput = $process->getIncrementalOutput();
                    if ($newOutput) {
                        $outputs[$cmd][] = $newOutput;
                    }
                }
            }

            // Refresh display
            $this->clearScreen();
            $this->displayTable($processes, $outputs);

            usleep(100000); // 100ms refresh rate
        }

        // Final display
        $this->clearScreen();
        $this->displayTable($processes, $outputs, true);
    }

    protected function displayTable(array $processes, array $outputs, bool $final = false): void
    {
        $numCols = count($processes);
        $colWidth = floor(($this->terminalWidth - ($numCols + 1)) / $numCols) - $this->padding;

        // Top border
        echo str_repeat('=', $this->terminalWidth) . "\n";

        // Header row - Command names
        echo '|';
        foreach (array_keys($processes) as $cmd) {
            echo $this->renderCell($cmd, $colWidth) . '|';
        }
        echo "\n";

        // Status row
        echo '|';

        echo "\n";

        echo str_repeat('-', $this->terminalWidth) . "\n";

        // Output content
        $maxLines = max(array_map(function ($output) {
            return count(explode("\n", implode('', $output)));
        }, $outputs)) ?: 1;

        $displayLines = $final ? $maxLines : min($maxLines, 20);

        for ($i = 0; $i < $displayLines; $i++) {
            echo '|';
            foreach ($outputs as $output) {
                $lines = explode("\n", implode('', $output));
                $line = $lines[$i] ?? '';
                echo $this->renderCell($line, $colWidth) . '|';
            }
            echo "\n";
        }

        // Bottom border
        echo str_repeat('=', $this->terminalWidth) . "\n";

        if (!$final) {
            echo "Refreshing... (Ctrl+C to stop)\n";
        } else {
            echo "All processes completed.\n";
        }
    }

    protected function renderCell(string $text, int $width): string
    {
        $truncated = $this->truncate($text, $width);
        $padded = ' ' . $truncated . ' ';
        return str_pad($padded, $width + 2); // +2 for padding
    }

    protected function clearScreen(): void
    {
        // ANSI escape code to clear screen and move cursor to top-left
        echo "\033[2J\033[H";
    }

    protected function getTerminalWidth(): int
    {
        // Try to get terminal width, default to 120 if unable
        $width = (int) exec('tput cols 2>/dev/null');
        return $width > 0 ? $width : 120;
    }

    protected function truncate(string $text, int $length): string
    {
        $text = str_replace(["\r"], '', $text);
        return mb_strlen($text) > $length
            ? mb_substr($text, 0, $length - 3) . '...'
            : $text;
    }
}