<?php

declare(strict_types=1);

/**
 * Alerts Shortcode
 *
 * Generates a bootstrap-styled Alert
 * with lots of variety
 */

namespace UAMS_Shortcakes\Shortcodes;

/**
 * Class Alert
 */
class TextBox extends Shortcode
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
            'background' => 'none',
            'imagebg' => null,
            'titletxt' => null,
            'fullscreen' => false,
            'customclass' => '',
        ];
    }

    /**
     * gets the arguments needed for shortcake
     */
    public static function get_shortcode_ui_args(): array
    {
        return [
            'label' => esc_html__('Text Box', 'uams_shortcodes'),
            'listItemImage' => 'dashicons-info',
            'inner_content' => [
                'label' => esc_html__('Text Box Body', 'uams_shortcodes'),
                'description' => esc_html__('Main content of your text box. Text and basic HTML tags can be added here.', 'uams_shortcodes'),
                'encode' => true,
            ],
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
                'label' => esc_html__('Background Color', 'uams_shortcodes'),
                'attr' => 'background',
                'type' => 'select',
                'description' => 'See examples of <a href="https://design.oit.ncsu.edu/docs/ncsu-shortcodes/alerts/" target="_blank">each type of alert</a> on the <a href="https://design.oit.ncsu.edu/docs/" target="_blank">OIT Design documentation site</a>.',
                'encode' => false,
                'options' => [
                    'none' => 'None',
                    'red' => 'Red',
                    'gray' => 'Gray',
                    'blue' => 'Blue',
                    'image' => 'Image',
                ],
            ],
            [
                'label' => esc_html__('Image Background', 'uams_shortcodes'),
                'attr' => 'imagebg',
                'type' => 'attachment',
                'description' => 'Used for image background only.',
                'libraryType' => ['image'],
                'addButton' => 'Select Image',
                'frameTitle' => 'Select Image',
            ],
            [
                'label' => esc_html__('Text Color', 'uams_shortcodes'),
                'attr' => 'txtcolor',
                'type' => 'radio',
                'options' => [
                    'dark' => 'Dark',
                    'light' => 'Light',
                ],
                'description' => 'Choose the color of the text (Dark text over light colored images or light over darker images).',
            ],
            [
                'label' => esc_html__('Title', 'uams_shortcodes'),
                'attr' => 'titletxt',
                'type' => 'text',
                'description' => 'The title heading of the box',
            ],
            [
                'label' => esc_html__('Full screen?', 'uams_shortcodes'),
                'attr' => 'fullscreen',
                'type' => 'checkbox',
                'description' => '<strong>Note:</strong> This option only works on full width page template (No sidebar). You may get unintended results on pages with sidebar.',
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
     * return (not echo) our Alert element
     */
    public static function callback($attrs, $content = ''): string
    {
        $attrs = (is_array($attrs))
            ? array_merge(self::defaults(), $attrs)
            : self::defaults();

        // Valid types only
        if (! empty($attrs['background'])) {
            $background = (in_array($attrs['background'], ['red', 'gray', 'blue', 'image'])) ? sanitize_html_class($attrs['background']) : 'none';
        } else {
            $background = 'none';
        }

        // @pest-mutate-ignore: EqualToIdentical
        if ($attrs['background'] == 'image' && $attrs['imagebg']) {
            $imagebg = 'style="background-image:url('.wp_kses_post(wp_get_attachment_image_url($attrs['imagebg'], 'Full')).');"';
        } else {
            $imagebg = null;
        }

        if (! empty($attrs['txtcolor'])) {
            // @pest-mutate-ignore: EqualToIdentical
            $txtcolor = ($attrs['txtcolor'] == 'light') ? 'light' : 'dark';
        } else {
            $txtcolor = 'dark';
        }

        $titletxt = wp_kses_post($attrs['titletxt']);

        if ($attrs['fullscreen'] == true) {
            $fullscreen = 'uams-full-width';
        } else {
            $fullscreen = null;
        }

        $textcontent = wp_kses_post($content);

        $customclass = implode(' ', array_map(sanitize_html_class(...), explode(',', $attrs['customclass'])));

        return sprintf(
            '<div class="text-box-wrapper %s %s %s %s" %s><h2 class="text-box-title">%s</h2><div class="text-box-content">%s</div></div>',
            $background,
            $txtcolor,
            $fullscreen,
            esc_attr($customclass),
            $imagebg,
            $titletxt,
            wpautop(urldecode($textcontent))
        );
    }
}
