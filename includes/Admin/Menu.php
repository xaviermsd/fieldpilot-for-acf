<?php
/**
 * Admin menu and screen dispatch.
 *
 * @package ACFJP
 */

declare( strict_types = 1 );

namespace ACFJP\Admin;

use ACFJP\Admin\Screens\Dashboard;
use ACFJP\Admin\Screens\Diagnostics;
use ACFJP\Admin\Screens\Export;
use ACFJP\Admin\Screens\History;
use ACFJP\Admin\Screens\Import;
use ACFJP\Admin\Screens\Settings;
use ACFJP\Apply\Guard;
use ACFJP\Core\Container;

defined( 'ABSPATH' ) || exit;

final class Menu {

	public const SLUG = 'fieldpilot-for-acf';

	/**
	 * Admin menu icon: assets/images/fieldpilot-menu-icon.svg as a base64 data URI.
	 *
	 * WordPress only recolours a menu icon to match the admin colour scheme (grey at rest,
	 * white on hover and when active) when it is a `data:image/svg+xml;base64,` URI whose
	 * shapes use `fill` attributes. A plain file URL is shown as an <img> in its own colours,
	 * and strokes are never repainted. So the SVG is one colour and fill-only. If you edit
	 * the SVG, regenerate this string; MenuIconTest fails until you do.
	 */
	public const ICON = 'data:image/svg+xml;base64,PHN2ZyB4bWxucz0iaHR0cDovL3d3dy53My5vcmcvMjAwMC9zdmciIHZpZXdCb3g9IjAgMCAyNTYgMjU2Ij48cGF0aCBmaWxsPSJibGFjayIgZmlsbC1ydWxlPSJldmVub2RkIiBkPSJNMTI4IDIzYTEwNSAxMDUgMCAxIDAgMCAyMTBhMTA1IDEwNSAwIDEgMCAwLTIxMHptMCAxOGE4NyA4NyAwIDEgMSAwIDE3NGE4NyA4NyAwIDEgMSAwLTE3NHoiLz48cmVjdCBmaWxsPSJibGFjayIgeD0iMTE4IiB5PSIwIiB3aWR0aD0iMjAiIGhlaWdodD0iNTIiIHJ4PSIxMCIvPjxyZWN0IGZpbGw9ImJsYWNrIiB4PSIxMTgiIHk9IjIwNCIgd2lkdGg9IjIwIiBoZWlnaHQ9IjUyIiByeD0iMTAiLz48cmVjdCBmaWxsPSJibGFjayIgeD0iMCIgeT0iMTE4IiB3aWR0aD0iNTIiIGhlaWdodD0iMjAiIHJ4PSIxMCIvPjxyZWN0IGZpbGw9ImJsYWNrIiB4PSIyMDQiIHk9IjExOCIgd2lkdGg9IjUyIiBoZWlnaHQ9IjIwIiByeD0iMTAiLz48cGF0aCBmaWxsPSJibGFjayIgZD0iTTEyOCA2MkwxNzIgMTU4TDEyOCAxMzZMODQgMTU4WiIvPjxyZWN0IGZpbGw9ImJsYWNrIiB4PSI3NyIgeT0iMTY3IiB3aWR0aD0iMTAyIiBoZWlnaHQ9IjE4IiByeD0iOSIvPjwvc3ZnPg==';

	public function __construct( private readonly Container $container ) {}

	public function register(): void {
		add_action( 'admin_menu', array( $this, 'addPages' ) );
		add_filter(
			'plugin_action_links_' . plugin_basename( ACFJP_FILE ),
			array( $this, 'filterActionLinks' )
		);
	}

	/**
	 * Appends shortcut action links under the plugin title in wp-admin/plugins.php.
	 *
	 * @param array<string, string> $actions Existing action links.
	 * @return array<string, string>
	 */
	public function filterActionLinks( array $actions ): array {
		$custom = array(
			'settings' => sprintf(
				'<a href="%s">%s</a>',
				esc_url( admin_url( 'admin.php?page=' . self::SLUG . '-settings' ) ),
				esc_html__( 'Settings', 'fieldpilot-for-acf' )
			),
			'guide'    => sprintf(
				'<a href="%s">%s</a>',
				esc_url( admin_url( 'admin.php?page=' . self::SLUG . '-import#guide' ) ),
				esc_html__( 'Schema & Operations Guide', 'fieldpilot-for-acf' )
			),
		);

		return array_merge( $actions, $custom );
	}

	public function addPages(): void {
		$capability = (string) apply_filters( 'acfjp_capability', Guard::CAPABILITY );

		add_menu_page(
			__( 'FieldPilot for ACF', 'fieldpilot-for-acf' ),
			__( 'FieldPilot', 'fieldpilot-for-acf' ),
			$capability,
			self::SLUG,
			array( $this, 'renderDashboard' ),
			self::ICON,
			81
		);

		$pages = array(
			''             => __( 'Dashboard', 'fieldpilot-for-acf' ),
			'-import'      => __( 'Import JSON', 'fieldpilot-for-acf' ),
			'-history'     => __( 'History', 'fieldpilot-for-acf' ),
			'-export'      => __( 'Export', 'fieldpilot-for-acf' ),
			'-diagnostics' => __( 'Diagnostics', 'fieldpilot-for-acf' ),
			'-settings'    => __( 'Settings', 'fieldpilot-for-acf' ),
		);

		$callbacks = array(
			''             => array( $this, 'renderDashboard' ),
			'-import'      => array( $this, 'renderImport' ),
			'-history'     => array( $this, 'renderHistory' ),
			'-export'      => array( $this, 'renderExport' ),
			'-diagnostics' => array( $this, 'renderDiagnostics' ),
			'-settings'    => array( $this, 'renderSettings' ),
		);

		foreach ( $pages as $suffix => $title ) {
			add_submenu_page(
				self::SLUG,
				$title,
				$title,
				$capability,
				self::SLUG . $suffix,
				$callbacks[ $suffix ]
			);
		}
	}

	public function renderDashboard(): void {
		( new Dashboard( $this->container ) )->render();
	}

	public function renderImport(): void {
		( new Import( $this->container ) )->render();
	}

	public function renderHistory(): void {
		( new History( $this->container ) )->render();
	}

	public function renderExport(): void {
		( new Export( $this->container ) )->render();
	}

	public function renderDiagnostics(): void {
		( new Diagnostics( $this->container ) )->render();
	}

	public function renderSettings(): void {
		( new Settings( $this->container ) )->render();
	}
}
