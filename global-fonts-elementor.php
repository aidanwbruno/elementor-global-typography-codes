<?php
/**
 * Plugin Name: Elementor — Códigos de Tipografia Global
 * Description: Lista apenas os CÓDIGOS dos tokens de tipografia global do Elementor (custom e sistêmicos), com seus respectivos nomes.
 * Version:     1.0.0
 * Author:      Aidan W Bruno
 * License:     GPL-2.0+
 */

if ( ! defined( 'ABSPATH' ) ) exit;

final class EGTC_Elementor_Global_Typography_Codes {
    const SLUG    = 'egtc-elementor-global-typography-codes';
    const VERSION = '1.0.0';

    public function __construct() {
        add_action( 'plugins_loaded', [ $this, 'boot' ], 11 );
    }

    public function boot() {
        if ( ! did_action( 'elementor/loaded' ) ) {
            add_action( 'admin_notices', function () {
                echo '<div class="notice notice-error"><p><strong>Elementor — Códigos de Tipografia Global:</strong> o Elementor precisa estar ativo.</p></div>';
            } );
            return;
        }

        add_action( 'admin_menu', [ $this, 'menu' ] );
        add_action( 'admin_enqueue_scripts', [ $this, 'assets' ] );
        add_action( 'wp_ajax_egtc_get_codes', [ $this, 'ajax_get_codes' ] );
    }

    public function menu() {
        add_management_page(
            'Códigos Tipografia (Elementor)',
            'Códigos Tipografia (Elementor)',
            'manage_options',
            self::SLUG,
            [ $this, 'page' ]
        );
    }

    public function assets( $hook ) {
        if ( $hook !== 'tools_page_' . self::SLUG ) return;

        wp_enqueue_style(
            self::SLUG,
            plugins_url( 'assets/admin.css', __FILE__ ),
            [],
            self::VERSION
        );

        wp_enqueue_script(
            self::SLUG,
            plugins_url( 'assets/admin.js', __FILE__ ),
            [ 'jquery' ],
            self::VERSION,
            true
        );

        wp_localize_script( self::SLUG, 'EGTC_VARS', [
            'ajax'  => admin_url( 'admin-ajax.php' ),
            'nonce' => wp_create_nonce( self::SLUG . '_nonce' ),
        ] );
    }

    public function page() {
        ?>
        <div class="egtc-wrap">
            <h1>Elementor — Códigos de Tipografia Global</h1>
            <p>Mostra apenas os <strong>códigos</strong> (IDs) de tipografia dos <em>Global Tokens</em> do Elementor, inclusive os sistêmicos <code>primary</code>, <code>secondary</code>, <code>text</code> e <code>accent</code>.</p>

            <div class="egtc-actions">
                <button id="egtc-refresh" class="button button-primary">Atualizar</button>
            </div>

            <div id="egtc-results" class="egtc-results" aria-live="polite">
                <div class="egtc-loading">Carregando…</div>
            </div>

            <p class="description">
                Dica: o código aparece nas CSS vars assim: <code>--e-global-typography-&lt;código&gt;-font-family</code>.
            </p>
        </div>
        <?php
    }

    public function ajax_get_codes() {
        check_ajax_referer( self::SLUG . '_nonce', 'nonce' );
        wp_send_json_success( [ 'rows' => $this->collect_codes() ] );
    }

    /**
     * Coleta códigos de tipografia do Kit ativo.
     * Retorna array de linhas: ['code' => '0025a59c', 'name' => 'Minha Fonte', 'type' => 'Custom'|'System']
     */
    private function collect_codes(): array {
        $rows = [];

        // 1) Pega Kit ativo
        try {
            $kit = \Elementor\Plugin::$instance->kits_manager->get_active_kit();
        } catch ( \Throwable $e ) {
            $kit = null;
        }

        if ( ! $kit ) return $rows;

        // 2) Sistêmicos (Primary/Secondary/Text/Accent)
        $system = $kit->get_settings_for_display( 'system_typography' );
        if ( empty( $system ) ) {
            $system = $kit->get_settings_for_display( 'global_typography' ); // fallback
        }
        if ( is_array( $system ) ) {
            $map = [
                'primary'   => 'Primary',
                'secondary' => 'Secondary',
                'text'      => 'Text',
                'accent'    => 'Accent',
            ];
            foreach ( $map as $code => $label ) {
                if ( isset( $system[ $code ] ) ) {
                    $title = $system[ $code ]['title'] ?? $label;
                    $rows[] = [
                        'code' => (string) $code,
                        'name' => (string) $title,
                        'type' => 'System',
                    ];
                }
            }
        }

        // 3) Custom tokens (repeater) — procuram entradas com `_id` e `title`
        // Percorre todos os settings do kit para achar arrays com padrão de token de tipografia
        $settings = $kit->get_settings_for_display();
        $foundIds = [];
        $walker = function( $node ) use ( &$walker, &$rows, &$foundIds ) {
            if ( is_array( $node ) ) {
                // Token típico: ['_id' => '0025a59c', 'title' => 'Meu Token', ...]
                if ( isset( $node['_id'] ) && isset( $node['title'] ) ) {
                    $id = (string) $node['_id'];
                    $title = (string) $node['title'];

                    // Heurística: garantir que parece ID de token (8+ hex) ou slug curto
                    if ( preg_match( '/^[a-f0-9]{6,}$/i', $id ) || preg_match( '/^[a-z0-9\-_]{3,}$/i', $id ) ) {
                        if ( ! isset( $foundIds[ $id ] ) ) {
                            $foundIds[ $id ] = true;
                            $rows[] = [
                                'code' => $id,
                                'name' => $title,
                                'type' => 'Custom',
                            ];
                        }
                    }
                }
                foreach ( $node as $v ) $walker( $v );
            }
        };
        $walker( $settings );

        // Ordena por tipo e nome
        usort( $rows, function( $a, $b ) {
            $t = strcmp( $a['type'], $b['type'] );
            if ( $t !== 0 ) return $t;
            return strcasecmp( $a['name'], $b['name'] );
        });

        return $rows;
    }
}

new EGTC_Elementor_Global_Typography_Codes();
