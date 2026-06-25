<?php
/**
 * Plugin Name: Bulk User Import
 * Plugin URI:  https://github.com/Hamad-mirza/Bulk-User-Import
 * Description: Bulk import users as WooCommerce Customers from a CSV file (username, email, password, first name, last name).
 * Version:     1.0.0
 * Author:      Muhammad Hamad
 * Author URI:  https://mrhammad.com
 * License:     GPL-2.0+
 * License URI: http://www.gnu.org/licenses/gpl-2.0.txt
 * Text Domain: bulk-user-import
 
*/

// Prevent direct access
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

define( 'ALLTECH_BUI_VERSION', '1.0.0' );
define( 'ALLTECH_BUI_PATH', plugin_dir_path( __FILE__ ) );
define( 'ALLTECH_BUI_URL', plugin_dir_url( __FILE__ ) );

/**
 * Add admin menu under Users
 */
function alltech_bui_admin_menu() {
    add_users_page(
        __( 'Bulk Import Users', 'alltech-bulk-user-import' ),
        __( 'Bulk Import (CSV)', 'alltech-bulk-user-import' ),
        'create_users',
        'alltech-bulk-user-import',
        'alltech_bui_render_admin_page'
    );
}
add_action( 'admin_menu', 'alltech_bui_admin_menu' );

/**
 * Render the admin page
 */
function alltech_bui_render_admin_page() {
    if ( ! current_user_can( 'create_users' ) ) {
        wp_die( __( 'You do not have permission to access this page.', 'alltech-bulk-user-import' ) );
    }

    $results = null;

    // Handle form submission
    if ( isset( $_POST['alltech_bui_submit'] ) && check_admin_referer( 'alltech_bui_import', 'alltech_bui_nonce' ) ) {
        $results = alltech_bui_handle_import();
    }

    // Determine default role
    $default_role = 'customer';
    if ( ! get_role( 'customer' ) ) {
        // WooCommerce not active or customer role missing
        $default_role = 'subscriber';
    }
    ?>
    <div class="wrap">
        <h1><?php esc_html_e( 'Bulk Import Users from CSV', 'alltech-bulk-user-import' ); ?></h1>
        <p><?php esc_html_e( 'Upload a CSV file to import users in bulk. Imported users will be assigned the WooCommerce "Customer" role.', 'alltech-bulk-user-import' ); ?></p>

        <?php if ( 'customer' !== $default_role ) : ?>
            <div class="notice notice-warning">
                <p><strong><?php esc_html_e( 'Warning:', 'alltech-bulk-user-import' ); ?></strong>
                <?php esc_html_e( 'WooCommerce is not active or the "Customer" role does not exist. Users will be imported as "Subscriber".', 'alltech-bulk-user-import' ); ?></p>
            </div>
        <?php endif; ?>

        <?php if ( $results ) : ?>
            <div class="notice notice-<?php echo $results['error_count'] > 0 ? 'warning' : 'success'; ?> is-dismissible">
                <p>
                    <strong><?php esc_html_e( 'Import complete.', 'alltech-bulk-user-import' ); ?></strong>
                    <?php
                    printf(
                        /* translators: 1: success count, 2: error count, 3: skipped count */
                        esc_html__( 'Successful: %1$d | Errors: %2$d | Skipped (already exists): %3$d', 'alltech-bulk-user-import' ),
                        (int) $results['success_count'],
                        (int) $results['error_count'],
                        (int) $results['skipped_count']
                    );
                    ?>
                </p>
            </div>

            <?php if ( ! empty( $results['log'] ) ) : ?>
                <h2><?php esc_html_e( 'Import Log', 'alltech-bulk-user-import' ); ?></h2>
                <table class="widefat striped">
                    <thead>
                        <tr>
                            <th><?php esc_html_e( 'Row', 'alltech-bulk-user-import' ); ?></th>
                            <th><?php esc_html_e( 'Username', 'alltech-bulk-user-import' ); ?></th>
                            <th><?php esc_html_e( 'Email', 'alltech-bulk-user-import' ); ?></th>
                            <th><?php esc_html_e( 'Status', 'alltech-bulk-user-import' ); ?></th>
                            <th><?php esc_html_e( 'Message', 'alltech-bulk-user-import' ); ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ( $results['log'] as $entry ) : ?>
                            <tr>
                                <td><?php echo esc_html( $entry['row'] ); ?></td>
                                <td><?php echo esc_html( $entry['username'] ); ?></td>
                                <td><?php echo esc_html( $entry['email'] ); ?></td>
                                <td>
                                    <?php if ( 'success' === $entry['status'] ) : ?>
                                        <span style="color:green;">&#10004; <?php esc_html_e( 'Created', 'alltech-bulk-user-import' ); ?></span>
                                    <?php elseif ( 'skipped' === $entry['status'] ) : ?>
                                        <span style="color:#b26a00;">&#9888; <?php esc_html_e( 'Skipped', 'alltech-bulk-user-import' ); ?></span>
                                    <?php else : ?>
                                        <span style="color:red;">&#10008; <?php esc_html_e( 'Error', 'alltech-bulk-user-import' ); ?></span>
                                    <?php endif; ?>
                                </td>
                                <td><?php echo esc_html( $entry['message'] ); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        <?php endif; ?>

        <h2><?php esc_html_e( 'CSV Format', 'alltech-bulk-user-import' ); ?></h2>
        <p><?php esc_html_e( 'Your CSV file must have a header row with the following columns (order does not matter):', 'alltech-bulk-user-import' ); ?></p>
        <ul style="list-style:disc;margin-left:20px;">
            <li><code>username</code> <?php esc_html_e( '(required)', 'alltech-bulk-user-import' ); ?></li>
            <li><code>email</code> <?php esc_html_e( '(required)', 'alltech-bulk-user-import' ); ?></li>
            <li><code>password</code> <?php esc_html_e( '(required)', 'alltech-bulk-user-import' ); ?></li>
            <li><code>first_name</code> <?php esc_html_e( '(optional)', 'alltech-bulk-user-import' ); ?></li>
            <li><code>last_name</code> <?php esc_html_e( '(optional)', 'alltech-bulk-user-import' ); ?></li>
        </ul>
        <p>
            <a href="<?php echo esc_url( add_query_arg( 'alltech_bui_sample', '1' ) ); ?>" class="button">
                <?php esc_html_e( 'Download Sample CSV', 'alltech-bulk-user-import' ); ?>
            </a>
        </p>

        <hr/>

        <h2><?php esc_html_e( 'Upload CSV', 'alltech-bulk-user-import' ); ?></h2>
        <form method="post" enctype="multipart/form-data">
            <?php wp_nonce_field( 'alltech_bui_import', 'alltech_bui_nonce' ); ?>
            <table class="form-table">
                <tr>
                    <th scope="row"><label for="alltech_bui_csv"><?php esc_html_e( 'CSV File', 'alltech-bulk-user-import' ); ?></label></th>
                    <td>
                        <input type="file" name="alltech_bui_csv" id="alltech_bui_csv" accept=".csv,text/csv" required />
                        <p class="description"><?php esc_html_e( 'Maximum upload size depends on your server configuration.', 'alltech-bulk-user-import' ); ?></p>
                    </td>
                </tr>
                <tr>
                    <th scope="row"><?php esc_html_e( 'Notifications', 'alltech-bulk-user-import' ); ?></th>
                    <td>
                        <label>
                            <input type="checkbox" name="alltech_bui_send_email" value="1" />
                            <?php esc_html_e( 'Send new-user notification email to each imported user', 'alltech-bulk-user-import' ); ?>
                        </label>
                    </td>
                </tr>
            </table>
            <p class="submit">
                <button type="submit" name="alltech_bui_submit" class="button button-primary">
                    <?php esc_html_e( 'Import Users', 'alltech-bulk-user-import' ); ?>
                </button>
            </p>
        </form>
    </div>
    <?php
}

/**
 * Handle sample CSV download
 */
function alltech_bui_maybe_download_sample() {
    if ( ! isset( $_GET['alltech_bui_sample'] ) || '1' !== $_GET['alltech_bui_sample'] ) {
        return;
    }
    if ( ! current_user_can( 'create_users' ) ) {
        return;
    }

    header( 'Content-Type: text/csv; charset=utf-8' );
    header( 'Content-Disposition: attachment; filename=sample-users.csv' );

    $out = fopen( 'php://output', 'w' );
    fputcsv( $out, array( 'username', 'email', 'password', 'first_name', 'last_name' ) );
    fputcsv( $out, array( 'johndoe', 'john@example.com', 'StrongPass!23', 'John', 'Doe' ) );
    fputcsv( $out, array( 'janedoe', 'jane@example.com', 'Secret!456', 'Jane', 'Doe' ) );
    fclose( $out );
    exit;
}
add_action( 'admin_init', 'alltech_bui_maybe_download_sample' );

/**
 * Handle the CSV import
 *
 * @return array Result summary with counts and log.
 */
function alltech_bui_handle_import() {
    $result = array(
        'success_count' => 0,
        'error_count'   => 0,
        'skipped_count' => 0,
        'log'           => array(),
    );

    if ( empty( $_FILES['alltech_bui_csv']['tmp_name'] ) ) {
        $result['log'][] = array(
            'row'      => '-',
            'username' => '-',
            'email'    => '-',
            'status'   => 'error',
            'message'  => __( 'No file uploaded.', 'alltech-bulk-user-import' ),
        );
        $result['error_count']++;
        return $result;
    }

    $file = $_FILES['alltech_bui_csv'];

    // Validate upload
    if ( UPLOAD_ERR_OK !== $file['error'] ) {
        $result['log'][] = array(
            'row'      => '-',
            'username' => '-',
            'email'    => '-',
            'status'   => 'error',
            'message'  => __( 'File upload error.', 'alltech-bulk-user-import' ),
        );
        $result['error_count']++;
        return $result;
    }

    // Validate file type (basic check)
    $filetype = wp_check_filetype( $file['name'], array( 'csv' => 'text/csv' ) );
    $ext      = strtolower( pathinfo( $file['name'], PATHINFO_EXTENSION ) );
    if ( 'csv' !== $ext ) {
        $result['log'][] = array(
            'row'      => '-',
            'username' => '-',
            'email'    => '-',
            'status'   => 'error',
            'message'  => __( 'File must be a .csv file.', 'alltech-bulk-user-import' ),
        );
        $result['error_count']++;
        return $result;
    }

    $send_email = ! empty( $_POST['alltech_bui_send_email'] );
    $role       = get_role( 'customer' ) ? 'customer' : 'subscriber';

    // Open the CSV
    $handle = fopen( $file['tmp_name'], 'r' );
    if ( ! $handle ) {
        $result['log'][] = array(
            'row'      => '-',
            'username' => '-',
            'email'    => '-',
            'status'   => 'error',
            'message'  => __( 'Could not read the uploaded file.', 'alltech-bulk-user-import' ),
        );
        $result['error_count']++;
        return $result;
    }

    // Read header row
    $headers = fgetcsv( $handle );
    if ( ! $headers ) {
        fclose( $handle );
        $result['log'][] = array(
            'row'      => '-',
            'username' => '-',
            'email'    => '-',
            'status'   => 'error',
            'message'  => __( 'CSV file is empty.', 'alltech-bulk-user-import' ),
        );
        $result['error_count']++;
        return $result;
    }

    // Strip BOM from first header if present
    if ( isset( $headers[0] ) ) {
        $headers[0] = preg_replace( '/^\xEF\xBB\xBF/', '', $headers[0] );
    }

    // Normalize headers: lowercase, trim, convert spaces/hyphens to underscores
    $headers = array_map(
        function ( $h ) {
            $h = strtolower( trim( $h ) );
            $h = str_replace( array( ' ', '-' ), '_', $h );
            return $h;
        },
        $headers
    );

    // Validate required headers
    $required = array( 'username', 'email', 'password' );
    $missing  = array_diff( $required, $headers );
    if ( ! empty( $missing ) ) {
        fclose( $handle );
        $result['log'][] = array(
            'row'      => '-',
            'username' => '-',
            'email'    => '-',
            'status'   => 'error',
            'message'  => sprintf(
                /* translators: %s: comma-separated list of missing column names */
                __( 'Missing required columns: %s', 'alltech-bulk-user-import' ),
                implode( ', ', $missing )
            ),
        );
        $result['error_count']++;
        return $result;
    }

    $row_number = 1; // header is row 1

    while ( ( $row = fgetcsv( $handle ) ) !== false ) {
        $row_number++;

        // Skip completely empty rows
        if ( 1 === count( $row ) && ( null === $row[0] || '' === trim( (string) $row[0] ) ) ) {
            continue;
        }

        // Build associative array
        $data = array();
        foreach ( $headers as $i => $key ) {
            $data[ $key ] = isset( $row[ $i ] ) ? trim( $row[ $i ] ) : '';
        }

        $username   = isset( $data['username'] ) ? sanitize_user( $data['username'], true ) : '';
        $email      = isset( $data['email'] ) ? sanitize_email( $data['email'] ) : '';
        $password   = isset( $data['password'] ) ? $data['password'] : '';
        $first_name = isset( $data['first_name'] ) ? sanitize_text_field( $data['first_name'] ) : '';
        $last_name  = isset( $data['last_name'] ) ? sanitize_text_field( $data['last_name'] ) : '';

        // Validate required fields
        if ( empty( $username ) || empty( $email ) || empty( $password ) ) {
            $result['log'][] = array(
                'row'      => $row_number,
                'username' => $username,
                'email'    => $email,
                'status'   => 'error',
                'message'  => __( 'Missing required field (username, email, or password).', 'alltech-bulk-user-import' ),
            );
            $result['error_count']++;
            continue;
        }

        // Validate email
        if ( ! is_email( $email ) ) {
            $result['log'][] = array(
                'row'      => $row_number,
                'username' => $username,
                'email'    => $email,
                'status'   => 'error',
                'message'  => __( 'Invalid email address.', 'alltech-bulk-user-import' ),
            );
            $result['error_count']++;
            continue;
        }

        // Check if username or email exists
        if ( username_exists( $username ) ) {
            $result['log'][] = array(
                'row'      => $row_number,
                'username' => $username,
                'email'    => $email,
                'status'   => 'skipped',
                'message'  => __( 'Username already exists.', 'alltech-bulk-user-import' ),
            );
            $result['skipped_count']++;
            continue;
        }

        if ( email_exists( $email ) ) {
            $result['log'][] = array(
                'row'      => $row_number,
                'username' => $username,
                'email'    => $email,
                'status'   => 'skipped',
                'message'  => __( 'Email already exists.', 'alltech-bulk-user-import' ),
            );
            $result['skipped_count']++;
            continue;
        }

        // Create the user
        $user_id = wp_insert_user(
            array(
                'user_login'   => $username,
                'user_email'   => $email,
                'user_pass'    => $password,
                'first_name'   => $first_name,
                'last_name'    => $last_name,
                'display_name' => trim( $first_name . ' ' . $last_name ) ?: $username,
                'role'         => $role,
            )
        );

        if ( is_wp_error( $user_id ) ) {
            $result['log'][] = array(
                'row'      => $row_number,
                'username' => $username,
                'email'    => $email,
                'status'   => 'error',
                'message'  => $user_id->get_error_message(),
            );
            $result['error_count']++;
            continue;
        }

        // Also save billing first/last name for WooCommerce if available
        if ( 'customer' === $role ) {
            if ( $first_name ) {
                update_user_meta( $user_id, 'billing_first_name', $first_name );
                update_user_meta( $user_id, 'shipping_first_name', $first_name );
            }
            if ( $last_name ) {
                update_user_meta( $user_id, 'billing_last_name', $last_name );
                update_user_meta( $user_id, 'shipping_last_name', $last_name );
            }
            update_user_meta( $user_id, 'billing_email', $email );
        }

        // Optional notification
        if ( $send_email ) {
            // Second arg 'user' sends the new-user email to the user only
            wp_new_user_notification( $user_id, null, 'user' );
        }

        $result['log'][] = array(
            'row'      => $row_number,
            'username' => $username,
            'email'    => $email,
            'status'   => 'success',
            'message'  => sprintf(
                /* translators: %d: user ID */
                __( 'Created (ID: %d)', 'alltech-bulk-user-import' ),
                (int) $user_id
            ),
        );
        $result['success_count']++;
    }

    fclose( $handle );
    return $result;
}
