<?php
/**
 * Uninstall script for My LLMs.txt Generator
 * This file is executed when the plugin is deleted from WordPress
 */

if (!defined('WP_UNINSTALL_PLUGIN')) {
    exit;
}

// Delete the options from database
delete_option('llms_txt_settings');

// Delete the llms.txt file
$file_path = ABSPATH . 'llms.txt';
if (file_exists($file_path)) {
    @unlink($file_path);
}