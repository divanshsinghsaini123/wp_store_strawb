<?php
/**
 * The base configuration for WordPress
 *
 * The wp-config.php creation script uses this file during the installation.
 * You don't have to use the website, you can copy this file to "wp-config.php"
 * and fill in the values.
 *
 * This file contains the following configurations:
 *
 * * Database settings
 * * Secret keys
 * * Database table prefix
 * * ABSPATH
 *
 * @link https://developer.wordpress.org/advanced-administration/wordpress/wp-config/
 *
 * @package WordPress
 */

// ** Database settings - You can get this info from your web host ** //
/** The name of the database for WordPress */
define( 'DB_NAME', 'wp_store' );

/** Database username */
define( 'DB_USER', 'wp_user' );

/** Database password */
define( 'DB_PASSWORD', 'StrongPassword123!' );

/** Database hostname */
define( 'DB_HOST', '127.0.0.1' );

/** Database charset to use in creating database tables. */
define( 'DB_CHARSET', 'utf8mb4' );

/** The database collate type. Don't change this if in doubt. */
define( 'DB_COLLATE', '' );

/**#@+
 * Authentication unique keys and salts.
 *
 * Change these to different unique phrases! You can generate these using
 * the {@link https://api.wordpress.org/secret-key/1.1/salt/ WordPress.org secret-key service}.
 *
 * You can change these at any point in time to invalidate all existing cookies.
 * This will force all users to have to log in again.
 *
 * @since 2.6.0
 */
define( 'AUTH_KEY',         'w}mNOBo.R-:*FN^$13rh7| @7YZ#E0ha!nSkI*C+avaZ<sR[t&Nu8OCyu[4]DUDW' );
define( 'SECURE_AUTH_KEY',  'fB95QJ7b@YlPH|L!tP7>,WC<I}_Tps<nj[Ma.?id9[f2On<TKwt;r*3n33xiY}cA' );
define( 'LOGGED_IN_KEY',    'z8m*O7in(e+~p(adcSRQrfC72TCyPmROX)w{.?Eknf<oC3&+((FXm!xKm0X|s1&1' );
define( 'NONCE_KEY',        'vae_@q*: jjp?c|@:;$;NfFf5b 5&|U(($lGyZ:C{5j<0y0V~S: }{Mko!>!+c<w' );
define( 'AUTH_SALT',        'xX:~^B>1{l)X&UUZwFQBw65zv,_NpxEW`.KZo>g%#[.;sI/#(S&*O%9m~GOj<GB3' );
define( 'SECURE_AUTH_SALT', '<w1V[HV/tY +SchYW* eAoJS+p4F|/b9-_UayBd:J]pA=0xc%NH:fJ=xcQ@kFKX>' );
define( 'LOGGED_IN_SALT',   'cbUqoGJX@*6?Xn@I84[^{zzdu@Q0WAG%>?@W(1G.qJf =^o]}_Qp.Ml3S<m+EA,U' );
define( 'NONCE_SALT',       '=Zx/f+0eZ0fMG|]<#e{(G7|K5x6/m# D|`aX*cy+_Q_ov`UQraQlG^API=QU] ;U' );



define('WP_HOME', 'http://wp.130.210.29.173.nip.io');
define('WP_SITEURL', 'http://wp.130.210.29.173.nip.io');
define('FORCE_SSL_ADMIN', false);
if (isset($_SERVER['HTTP_X_FORWARDED_PROTO']) && $_SERVER['HTTP_X_FORWARDED_PROTO'] === 'https') {
    $_SERVER['HTTPS'] = 'on';
}						
/**#@-*/

/**
 * WordPress database table prefix.
 *
 * You can have multiple installations in one database if you give each
 * a unique prefix. Only numbers, letters, and underscores please!
 *
 * At the installation time, database tables are created with the specified prefix.
 * Changing this value after WordPress is installed will make your site think
 * it has not been installed.
 *
 * @link https://developer.wordpress.org/advanced-administration/wordpress/wp-config/#table-prefix
 */
$table_prefix = 'wp_';

/**
 * For developers: WordPress debugging mode.
 *
 * Change this to true to enable the display of notices during development.
 * It is strongly recommended that plugin and theme developers use WP_DEBUG
 * in their development environments.
 *
 * For information on other constants that can be used for debugging,
 * visit the documentation.
 *
 * @link https://developer.wordpress.org/advanced-administration/debug/debug-wordpress/
 */
define( 'WP_DEBUG', false );define( 'FS_METHOD', 'direct' );


// add_filter( 'wp_is_application_passwords_available', '__return_true' );
/* Add any custom values between this line and the "stop editing" line. */
                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                    

define( 'WP_MEMORY_LIMIT', '256M' );
define( 'WP_MAX_MEMORY_LIMIT', '512M' );
define( 'STRAWB_SMTP_USER', 'divansh.core@gmail.com' );
define( 'STRAWB_SMTP_PASS', 'jbbi pgfn cbpg htvz' );
/* That's all, stop editing! Happy publishing. */

/** Absolute path to the WordPress directory. */
if ( ! defined( 'ABSPATH' ) ) {
	define( 'ABSPATH', __DIR__ . '/' );
}

/** Sets up WordPress vars and included files. */
require_once ABSPATH . 'wp-settings.php';
