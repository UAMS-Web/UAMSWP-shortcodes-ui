<?php

declare(strict_types=1);

use Pest\Arch\Support\Composer;
use UAMS_Shortcakes\Shortcodes\Shortcode;

/*
 * The arch plugin finds a namespace's files through Composer's PSR-4 prefixes,
 * and this plugin's classes are loaded by its own autoloader, so Composer maps
 * none of them. Without the first line below every rule here passes on an
 * empty set; the third maps the controls' fixture. The arch plugin turns the rest of a namespace into a folder name under
 * the mapped directory, which would look for `inc/Shortcodes`; the folder is
 * `inc/shortcodes`, found only on a file system that ignores case, so the
 * sub-namespace gets its own prefix. Composer's loader tries these prefixes
 * before the plugin's own autoloader and finds no file, since no class file is
 * named for its class.
 */
Composer::loader()->addPsr4('UAMS_Shortcakes\\', [dirname(__DIR__, 2).'/inc']);
Composer::loader()->addPsr4('UAMS_Shortcakes\\Shortcodes\\', [dirname(__DIR__, 2).'/inc/shortcodes']);
Composer::loader()->addPsr4('UAMS_Shortcakes_Arch_Fixture\\', [__DIR__.'/../Fixtures/Arch']);

/*
 * The global `UAMS_Shortcakes` class shares the prefix and lives in `inc`, so
 * `expect('UAMS_Shortcakes')` covers it and every namespaced class. The plugin
 * header file is outside `inc` and is not covered. `exit` stays allowed: the
 * asset proxy and the AJAX handler end the request with it after sending a
 * response. `die` is not listed: Pint's `no_alias_language_construct_call`
 * fixer already rewrites it to `exit`.
 *
 * Only a name defined in the test process can be forbidden: the arch plugin
 * resolves a function name to the function before it matches a call, and
 * finds nothing for one that is not defined. So `dd` (not defined here)
 * cannot be ruled on. Of the WordPress functions, only the hook functions
 * Brain Monkey's setUp() defines are seen in every run; any other is defined
 * only once a test mocks it, so a rule on one would pass or fail by test order.
 */
const FORBIDDEN_DEBUG_CALLS = ['eval', 'var_dump', 'print_r'];

/*
 * Remote fetches go through the WordPress HTTP API, where the asset proxy's
 * `wp_safe_remote_get()` refuses private and local addresses; a raw socket or
 * cURL handle, or a shell, would bypass that.
 */
const FORBIDDEN_RAW_IO_CALLS = ['curl_init', 'fsockopen', 'shell_exec', 'exec', 'system', 'passthru', 'proc_open', 'popen'];

arch('shipped code calls no eval or debug dump')
    ->expect('UAMS_Shortcakes')
    ->not->toUse(FORBIDDEN_DEBUG_CALLS);

arch('shipped code opens no socket, cURL handle or shell')
    ->expect('UAMS_Shortcakes')
    ->not->toUse(FORBIDDEN_RAW_IO_CALLS);

/*
 * The attribute contract test selects the classes it checks by the text
 * `extends Shortcode`, so a class that stopped extending it would leave that
 * test without failing it.
 */
arch('every shortcode class extends Shortcode')
    ->expect('UAMS_Shortcakes\Shortcodes')
    ->classes()
    ->toExtend(Shortcode::class)
    ->ignoring(Shortcode::class);

// Controls: the rules' subject is not empty, and their matchers see each forbidden name.
arch('the rules see shipped code, which ends requests with exit')
    ->expect('UAMS_Shortcakes')
    ->toUse('exit');

arch('the extends rule sees the shortcode classes, which test with empty()')
    ->expect('UAMS_Shortcakes\Shortcodes')
    ->toUse('empty');

// The plugin and asset proxy classes extend nothing, so a matcher that read every class as extending Shortcode fails here.
arch('the extends matcher sees the classes that do not extend Shortcode')
    ->expect('UAMS_Shortcakes')
    ->classes()
    ->not->toExtend(Shortcode::class)
    ->ignoring('UAMS_Shortcakes\Shortcodes');

arch('the debug-call matcher sees each forbidden name where it is used')
    ->expect('UAMS_Shortcakes_Arch_Fixture')
    ->toUse(FORBIDDEN_DEBUG_CALLS);

arch('the raw I/O matcher sees each forbidden name where it is used')
    ->expect('UAMS_Shortcakes_Arch_Fixture')
    ->toUse(FORBIDDEN_RAW_IO_CALLS);
