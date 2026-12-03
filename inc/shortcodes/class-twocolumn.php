<?php

declare(strict_types=1);

/**
 * TwoColumn Shortcode
 *
 * Inserts a Bootstrap row with two columns
 */

namespace UAMS_Shortcakes\Shortcodes;

/**
 * Class TwoColumn
 */
class TwoColumn extends Shortcode
{
    /**
     * declare default attributes
     */
    /**
     * The default value of each attribute.
     *
     * @return array<string, mixed>
     */
    private static function defaults(): array
    {
        return [
            'col1' => '',
            'col2' => '',
            'ratio' => 'half-half',
            'customclass' => '',
        ];
    }

    /**
     * gets the arguments needed for shortcake
     */
    public static function get_shortcode_ui_args(): array
    {
        return [
            'label' => esc_html__('Row, 2 Columns', 'uams_shortcodes'),
            'listItemImage' => '<img src="'.esc_url(UAMS_SHORTCAKES_URL_ROOT.'admin/images/icon-twocolumn.png').'" />',
            'attrs' => self::get_attributes(),
        ];
    }

    /**
     * provide UI items for shortcake
     */
    public static function get_attributes(): array
    {
        return [
            [
                'label' => esc_html__('Column 1', 'uams_shortcodes'),
                'attr' => 'col1',
                'type' => 'textarea',
                'description' => 'Basic HTML supported. Line breaks automatically become new paragraphs.',
                'encode' => true,
            ],
            [
                'label' => esc_html__('Column 2', 'uams_shortcodes'),
                'attr' => 'col2',
                'type' => 'textarea',
                'description' => 'Basic HTML supported. Line breaks automatically become new paragraphs.',
                'encode' => true,
            ],
            [
                'label' => esc_html__('Column Width Ratio', 'uams_shortcodes'),
                'attr' => 'ratio',
                'type' => 'radio',
                'description' => 'Choose the widths for your columns. On mobile devices, columns stack vertically (left on top of right).',
                'encode' => false,
                'options' => [
                    'half-half' => '50% | 50%',
                    'third-twothirds' => '33% | 66%',
                    'quarter-threequarters' => '25% | 75%',
                    'twothirds-third' => '66% | 33%',
                    'threequarters-quarter' => '75% | 25%',
                ],
            ],
            [
                'label' => esc_html__('Custom CSS classes', 'uams_shortcodes'),
                'attr' => 'customclass',
                'type' => 'text',
                'description' => '',
                'encode' => false,
                'meta' => [
                    'placeholder' => 'Comma-separated list',
                ],
            ],
        ];
    }

    /**
     * return (not echo) our Two Column element
     */
    public static function callback(
        $attrs,
        // @pest-mutate-ignore: EmptyStringToNotEmpty
        $content = ''
    ): string {
        $attrs = array_merge(self::defaults(), $attrs);

        switch ($attrs['ratio']) {
            // @pest-mutate-ignore: BreakToContinue
            case 'half-half':
                $col1 = 'col-lg-6 col-md-6 col-sm-6 col-xs-12';
                $col2 = 'col-lg-6 col-md-6 col-sm-6 col-xs-12';
                break;

                // @pest-mutate-ignore: BreakToContinue
            case 'third-twothirds':
                $col1 = 'col-lg-4 col-md-4 col-sm-4 col-xs-12';
                $col2 = 'col-lg-8 col-md-8 col-sm-8 col-xs-12';
                break;

                // @pest-mutate-ignore: BreakToContinue
            case 'quarter-threequarters':
                $col1 = 'col-lg-3 col-md-3 col-sm-3 col-xs-12';
                $col2 = 'col-lg-9 col-md-9 col-sm-9 col-xs-12';
                break;

                // @pest-mutate-ignore: BreakToContinue
            case 'twothirds-third':
                $col1 = 'col-lg-8 col-md-8 col-sm-8 col-xs-12';
                $col2 = 'col-lg-4 col-md-4 col-sm-4 col-xs-12';
                break;

                // @pest-mutate-ignore: BreakToContinue
            case 'threequarters-quarter':
                $col1 = 'col-lg-9 col-md-9 col-sm-9 col-xs-12';
                $col2 = 'col-lg-3 col-md-3 col-sm-3 col-xs-12';
                break;

            default:
                $col1 = 'col-lg-6 col-md-6 col-sm-6 col-xs-12';
                $col2 = 'col-lg-6 col-md-6 col-sm-6 col-xs-12';
        }

        // Decode before filtering, so an encoded tag cannot slip past wp_kses_post().
        $contentcol1 = wp_kses_post(urldecode($attrs['col1']));
        $contentcol2 = wp_kses_post(urldecode($attrs['col2']));

        $customclass = implode(' ', array_map(sanitize_html_class(...), explode(',', $attrs['customclass'])));

        return sprintf(
            '<div class="row %s">
                <div class="inner-container">
                    <div class="%s">
                        %s
                    </div>
                    <div class="%s">
                        %s
                    </div>
                </div>
            </div>',
            esc_attr($customclass),
            $col1,
            wpautop(do_shortcode($contentcol1)),
            $col2,
            wpautop(do_shortcode($contentcol2))
        );
    }
}
