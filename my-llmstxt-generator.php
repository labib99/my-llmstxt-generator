<?php
/**
 * Plugin Name: My llms.txt Generator
 * Plugin URI: https://github.com/labib99/my-llmstxt-generator
 * Description: Generates an llms.txt file for WordPress site to help LLMs understand content structure (Not compatible with WordPress Multisite)
 * Version: 1.0.0
 * Author: Labib Ghassan
 * Author URI: https://github.com/labib99
 * License: GPL v2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: my-llmstxt-generator
 * 
 */

if (!defined('ABSPATH')) {
    exit;
}

class My_Llms_Txt_Generator {
    
    private $option_name = 'llms_txt_settings';
    
    public function __construct()
    {
        add_action('admin_menu', array($this, 'add_admin_menu'));
        add_action('admin_init', array($this, 'register_settings'));
        register_activation_hook(__FILE__, array($this, 'activate'));
        register_deactivation_hook(__FILE__, array($this, 'deactivate'));
    }
    
    public function activate()
    {
        // Save default settings if they don't exist
        if (!get_option($this->option_name)) {
            add_option($this->option_name, $this->get_default_settings());
        }

        $this->generate_llms_txt_file();
    }
    
    public function deactivate()
    {
        $this->delete_llms_txt_file();
    }
    
    public function generate_llms_txt_file($settings = null)
    {
        $file_path = ABSPATH . 'llms.txt';

        if (!is_writable(ABSPATH)) {
            return new WP_Error('permission_error', 'Root directory is not writable. Please check file permissions.');
        }

        if (!$settings) {
            $settings = get_option($this->option_name, $this->get_default_settings());
        }
        
        $content = $this->generate_llms_txt($settings);
        $result = file_put_contents($file_path, $content);
        
        if ($result === false) {
            return new WP_Error('file_error', 'Could not write llms.txt file. Check file permissions.');
        }
        
        return true;
    }
    
    public function delete_llms_txt_file()
    {
        $file_path = ABSPATH . 'llms.txt';
        if (file_exists($file_path)) {
            unlink($file_path);
        }
    }
    
    public function generate_llms_txt($settings)
    {
        $content = '';
        
        $title = $settings['custom_title'] ?: get_bloginfo('name');
        
        // Title section
        $content .= "# {$title}\n\n";

        // Tagline section (description)
        $description = get_bloginfo('description') ? "> " . get_bloginfo('description') : '';
        if ($settings['include_tagline'] && $description) {
            $content .= $description . "\n\n";
        }
        
        // Optional text section
        if (!empty($settings['optional_text'])) {
            $content .= $settings['optional_text'] . "\n\n";
        }

        // Pages section
        if ($settings['include_pages']) {
            $content .= "## Pages\n\n";
            $pages = get_pages(array('sort_column' => 'menu_order'));
            foreach ($pages as $page) {
                $content .= "- [{$page->post_title}](" . get_permalink($page->ID) . ")";
                if ($settings['include_pages_excerpts'] && $page->post_excerpt) {
                    $content .= ": " . wp_strip_all_tags($page->post_excerpt);
                }
                $content .= "\n";
            }
            $content .= "\n";
        }
        
        // Posts section
        if ($settings['include_posts']) {
            if ($settings['group_posts_by_category']) {
                $categories = get_categories(array(
                    'hide_empty' => true,
                    'orderby' => 'name'
                ));
                
                foreach ($categories as $category) {
                    $content .= "## {$category->name}\n\n";
                    
                    $posts = get_posts(array(
                        'category' => $category->term_id,
                        'numberposts' => $settings['posts_per_category'],
                        'orderby' => 'date',
                        'order' => 'DESC'
                    ));
                    
                    foreach ($posts as $post) {
                        $content .= "- [{$post->post_title}](" . get_permalink($post->ID) . ")";
                        if ($settings['include_posts_excerpts']) {
                            $excerpt = $post->post_excerpt ?: wp_trim_words($post->post_content, 20, '...');
                            $content .= ": " . wp_strip_all_tags($excerpt);
                        }
                        $content .= "\n";
                    }
                    $content .= "\n";
                }
            } else {
                $content .= "## Posts\n\n";

                $posts = get_posts(array(
                    'numberposts' => -1,
                    'orderby' => 'date',
                    'order' => 'DESC'
                ));
                
                foreach ($posts as $post) {
                    $content .= "- [{$post->post_title}](" . get_permalink($post->ID) . ")";
                    if ($settings['include_posts_excerpts']) {
                        $excerpt = $post->post_excerpt ?: wp_trim_words($post->post_content, 20, '...');
                        $content .= ": " . wp_strip_all_tags($excerpt);
                    }
                    $content .= "\n";
                }
                $content .= "\n";
            }
        }
        
        // Custom section
        if (!empty($settings['custom_sections'])) {
            $content .= $settings['custom_sections'] . "\n\n";
        }
        
        return apply_filters('llms_txt_content', $content);
    }
    
    private function get_default_settings()
    {
        return array(
            'custom_title' => '',
            'include_tagline' => true,
            'optional_text' => '',
            'include_pages' => true,
            'include_pages_excerpts' => true,
            'include_posts' => true,
            'group_posts_by_category' => false,
            'include_posts_excerpts' => true,
            'posts_per_category' => 10,
            'custom_sections' => ''
        );
    }
    
    public function add_admin_menu()
    {
        add_management_page(
            'My llms.txt Generator',
            'My llms.txt Generator',
            'manage_options',
            'my-llms-txt-generator',
            array($this, 'settings_page')
        );
    }
    
    public function register_settings()
    {
        register_setting(
            'llms_txt_settings_group',
            $this->option_name,
            array($this, 'save_settings')
        );
    }
    
    public function save_settings($input)
    {
        $sanitized = array();
        
        $sanitized['custom_title'] = isset($input['custom_title']) ? sanitize_text_field($input['custom_title']) : '';
        $sanitized['include_tagline'] = isset($input['include_tagline']) ? 1 : 0;
        $sanitized['optional_text'] = isset($input['optional_text']) ? sanitize_textarea_field($input['optional_text']) : '';
        $sanitized['include_pages'] = isset($input['include_pages']) ? 1 : 0;
        $sanitized['include_pages_excerpts'] = isset($input['include_pages_excerpts']) ? 1 : 0;
        $sanitized['include_posts'] = isset($input['include_posts']) ? 1 : 0;
        $sanitized['group_posts_by_category'] = isset($input['group_posts_by_category']) ? 1 : 0;
        $sanitized['include_posts_excerpts'] = isset($input['include_posts_excerpts']) ? 1 : 0;
        $sanitized['posts_per_category'] = isset($input['posts_per_category']) ? intval($input['posts_per_category']) : 10;
        $sanitized['custom_sections'] = isset($input['custom_sections']) ? sanitize_textarea_field($input['custom_sections']) : '';

        $this->generate_llms_txt_file($sanitized);
        
        return $sanitized;
    }
    
    public function settings_page()
    {
        // These variables are being used in settings.php
        $settings = get_option($this->option_name, $this->get_default_settings());
        $settings_exist = get_option($this->option_name);
        $file_path = ABSPATH . 'llms.txt';
        $file_exists = file_exists($file_path);
        $file_url = get_site_url() . '/llms.txt';
        
        include plugin_dir_path(__FILE__) . 'templates/settings.php';
    }
}

new My_Llms_Txt_Generator;