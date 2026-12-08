<?php

declare(strict_types=1);

namespace UAMS_Shortcakes_Arch_Fixture;

/**
 * Every call the architecture rules forbid, in one class no test runs.
 *
 * ArchitectureTest's controls point the rules' own matchers at this class, so
 * a matcher that stopped seeing one of these names fails a control instead of
 * passing the rule. The class is never loaded: the arch plugin parses the file.
 */
class ForbiddenCalls
{
    /**
     * Calls each forbidden name once.
     */
    public function calls(): void
    {
        var_dump('x');
        print_r('x');

        curl_init();
        shell_exec('true');
        exec('true');
        system('true');
        passthru('true');
        proc_open('true', [], $pipes);
        popen('true', 'r');
        fsockopen('localhost');
        eval('');
    }
}
