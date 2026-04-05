<?php
/*
Plugin Name: Network Site Stats Pro
Description: Quản lý tập trung thông số bài viết và hoạt động của các site con.
Version: 1.1
Author: Hung - IT Student
*/

if (!defined('ABSPATH')) exit;

// Hook dành riêng cho Network Admin
add_action('network_admin_menu', 'hung_plugin_network_menu');

function hung_plugin_network_menu() {
    add_menu_page(
        'Thống kê mạng lưới',
        'Quản lý Stats',
        'manage_network', // Chỉ Super Admin mới thấy
        'hung-network-stats',
        'hung_render_network_dashboard',
        'dashicons-database-view'
    );
}

function hung_render_network_dashboard() {
    // 1. Kiểm tra quyền truy cập
    if (!is_super_admin()) {
        wp_die('Bạn không có quyền truy cập trang này.');
    }

    // 2. Lấy danh sách site (giới hạn 100 site để tránh treo máy)
    $sites = get_sites(array('number' => 100)); 

    echo '<div class="wrap">';
    echo '<h1 class="wp-heading-inline">Bảng điều khiển quản trị mạng lưới</h1>';
    echo '<p>Dữ liệu được tổng hợp từ tất cả các site con trong hệ thống.</p>';
    
    echo '<table class="wp-list-table widefat fixed striped" style="margin-top: 20px;">';
    echo '<thead>
            <tr>
                <th width="50px">ID</th>
                <th>Tên Website</th>
                <th>Đường dẫn (Path)</th>
                <th>Số bài viết</th>
                <th>Hoạt động cuối</th>
            </tr>
          </thead>';
    echo '<tbody>';

    foreach ($sites as $site) {
        $blog_id = $site->blog_id;

        // BẮT ĐẦU CHUYỂN NGỮ CẢNH
        switch_to_blog($blog_id);

        $blog_details = get_blog_details($blog_id);
        $post_count = wp_count_posts()->publish;
        
        // Lấy ngày bài viết mới nhất
        $recent = get_posts(array(
            'numberposts' => 1,
            'post_status' => 'publish',
            'orderby'     => 'post_date',
            'order'       => 'DESC'
        ));
        $last_activity = (!empty($recent)) ? mysql2date('d/m/Y H:i', $recent[0]->post_date) : 'N/A';

        echo "<tr>
                <td><strong>#{$blog_id}</strong></td>
                <td><a href='" . get_admin_url($blog_id) . "'>{$blog_details->blogname}</a></td>
                <td><code>{$site->path}</code></td>
                <td><span class='post-count-badge'>{$post_count} bài viết</span></td>
                <td>{$last_activity}</td>
              </tr>";

        // QUAY LẠI NGỮ CẢNH CŨ (CỰC KỲ QUAN   TRỌNG)
        restore_current_blog();
    }

    echo '</tbody></table></div>';
    
    // Thêm một chút CSS cho bảng đẹp hơn trong báo cáo
    echo '<style>
        .post-count-badge { background: #e5e5e5; padding: 2px 8px; border-radius: 10px; font-size: 11px; }
        .wp-list-table th { font-weight: bold; }
    </style>';
}