<?php
/**
 * Settings Page Template
 * 
 * Available variables:
 * - $settings (array): Current plugin settings
 * - $settings_exist (bool): Whether settings exist in database
 * - $file_path (string): Full path to llms.txt file
 * - $file_exists (bool): Whether llms.txt file exists
 * - $file_url (string): URL to llms.txt file
 * - $this: Plugin instance with access to $this->option_name
 */

if (!defined('ABSPATH')) {
    exit;
}
?>

<div class="wrap">
    <h1>My llms.txt Generator Settings</h1>
    
    <!-- File Status -->
    <div class="notice <?php echo $file_exists ? 'notice-success' : 'notice-error'; ?>" style="padding: 15px; margin: 20px 0;">
        <h3 style="margin-top: 0;">File Status</h3>
        <?php if ($file_exists): ?>
            <p>✓ llms.txt file exists at: <code><?php echo esc_html($file_path); ?></code></p>
            <p>View it at: <a href="<?php echo esc_url($file_url); ?>" target="_blank"><?php echo esc_html($file_url); ?></a></p>
        <?php else: ?>
            <p>✗ llms.txt file not found. This might be a permissions issue.</p>
            <p>Expected location: <code><?php echo esc_html($file_path); ?></code></p>
            <p>Try to generate file by clicking "Save Changes" below</p>
        <?php endif; ?>
    </div>
    
    <!-- Database Status -->
    <div class="notice <?php echo $settings_exist ? 'notice-success' : 'notice-warning'; ?>" style="padding: 15px; margin: 20px 0;">
        <h3 style="margin-top: 0;">Database Status</h3>
        <?php if ($settings_exist): ?>
            <p>✓ Settings are saved in database (option name: <code><?php echo esc_attr($this->option_name); ?></code>)</p>
        <?php else: ?>
            <p>⚠ Settings not found in database yet. Click "Save Changes" below to initialized it</p>
        <?php endif; ?>
    </div>
    
    <!-- Settings Section -->
    <form method="post" action="options.php">
        <?php settings_fields('llms_txt_settings_group'); ?>
        
        <table class="form-table">
            <tr>
                <th scope="row">Custom Title</th>
                <td>
                    <input type="text" name="<?php echo esc_attr($this->option_name); ?>[custom_title]" value="<?php echo esc_attr($settings['custom_title']); ?>" class="regular-text">
                    <p class="description">Custom Title (if left empty, the Site Title will be used)</p>
                </td>
            </tr>

            <tr>
                <th scope="row">Include Tagline</th>
                <td>
                    <label>
                        <input type="checkbox" name="<?php echo esc_attr($this->option_name); ?>[include_tagline]" value="1" <?php checked($settings['include_tagline'], 1); ?>>
                        Include WordPress tagline
                    </label>
                </td>
            </tr>

            <tr>
                <th scope="row">Optional Description & Details</th>
                <td>
                    <textarea name="<?php echo esc_attr($this->option_name); ?>[optional_text]" rows="10" class="large-text"><?php echo esc_textarea($settings['optional_text']); ?></textarea>
                    <p class="description">Optional descriptions and details inserted right before the list of URLs (e.g., important notes). Use markdown format.</p>
                </td>
            </tr>

            <tr>
                <th scope="row">Include Pages</th>
                <td>
                    <label>
                        <input type="checkbox" name="<?php echo esc_attr($this->option_name); ?>[include_pages]" value="1" <?php checked($settings['include_pages'], 1); ?>>
                        Include WordPress pages
                    </label>
                </td>
            </tr>

            <tr>
                <th scope="row">Include Pages Excerpts</th>
                <td>
                    <label>
                        <input type="checkbox" name="<?php echo esc_attr($this->option_name); ?>[include_pages_excerpts]" value="1" <?php checked($settings['include_pages_excerpts'], 1); ?>>
                        Add short descriptions for pages
                    </label>
                </td>
            </tr>
            
            <tr>
                <th scope="row">Include Posts</th>
                <td>
                    <label>
                        <input type="checkbox" name="<?php echo esc_attr($this->option_name); ?>[include_posts]" value="1" <?php checked($settings['include_posts'], 1); ?>>
                        Include blog posts
                    </label>
                </td>
            </tr>

            <tr>
                <th scope="row">Include Posts Excerpts</th>
                <td>
                    <label>
                        <input type="checkbox" name="<?php echo esc_attr($this->option_name); ?>[include_posts_excerpts]" value="1" <?php checked($settings['include_posts_excerpts'], 1); ?>>
                        Add short descriptions for posts. This setting will affect the custom posts as well.
                    </label>
                </td>
            </tr>

            <tr>
                <th scope="row">Group Posts By Category</th>
                <td>
                    <label>
                        <input type="checkbox" name="<?php echo esc_attr($this->option_name); ?>[group_posts_by_category]" value="1" <?php checked($settings['group_posts_by_category'], 1); ?>>
                        Organize posts by category
                    </label>
                </td>
            </tr>

            <tr>
                <th scope="row">Posts Per Category</th>
                <td>
                    <input type="number" name="<?php echo esc_attr($this->option_name); ?>[posts_per_category]" value="<?php echo esc_attr($settings['posts_per_category']); ?>" min="-1" max="100" class="small-text">
                    <p class="description">Maximum number of posts to show per category (notes: -1 = all)</p>
                </td>
            </tr>

            <tr>
                <th scope="row">Custom Sections</th>
                <td>
                    <textarea name="<?php echo esc_attr($this->option_name); ?>[custom_sections]" rows="10" class="large-text"><?php echo esc_textarea($settings['custom_sections']); ?></textarea>
                    <p class="description">Add custom markdown sections (e.g., API docs, special links). Use markdown format.</p>
                </td>
            </tr>
        </table>
        
        <?php submit_button('Save Changes and Regenerate File'); ?>
    </form>
    
    <hr>
    
    <h2>Preview</h2>
    <div style="background: #f5f5f5; padding: 20px; border: 1px solid #ddd; max-height: 500px; overflow-y: auto;">
        <pre style="white-space: pre-wrap; font-family: monospace; font-size: 12px;"><?php echo esc_html($this->generate_llms_txt($settings)); ?></pre>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {

    const pairs = [
        {
            parent: 'include_pages',
            child: 'include_pages_excerpts'
        },
        {
            parent: 'include_posts',
            child: 'include_posts_excerpts'
        },
        {
            parent: 'include_posts',
            child: 'group_posts_by_category'
        },
        {
            parent: 'group_posts_by_category',
            child: 'posts_per_category'
        },
    ];

    function getField(name) {
        return document.querySelector(`input[name="<?php echo esc_attr($this->option_name); ?>[${name}]"]`);
    }

    function updateState(parentName) {
        const parent = getField(parentName);

        pairs.filter(pair => pair.parent === parentName).forEach(pair => {
            const child = getField(pair.child);

            if (!parent || !child) return;

            if (parent.checked) {
                child.disabled = false;
            } else {
                child.disabled = true;
                if (child.type === 'checkbox') child.checked = false;
                if (child.type === 'number') child.value = 10;

                // apply to children of this child
                updateState(pair.child);
            }
        });
    }

    // Initial load
    pairs.forEach(pair => updateState(pair.parent));

    // Bind change events
    pairs.forEach(pair => {
        const parent = getField(pair.parent);
        if (parent) {
            parent.addEventListener('change', () => updateState(pair.parent));
        };
    });
});
</script>