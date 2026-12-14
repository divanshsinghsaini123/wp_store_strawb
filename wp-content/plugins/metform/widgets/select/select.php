<?php
namespace Elementor;

use MetForm\Utils\Util;

defined( 'ABSPATH' ) || exit;

Class MetForm_Input_Select extends Widget_Base{

    use \MetForm\Traits\Common_Controls;
    use \MetForm\Traits\Conditional_Controls;
    use \MetForm\Widgets\Widget_Notice;
    use \MetForm\Traits\Quiz_Control;

    public function get_name() {
		return 'mf-select';
    }

	public function get_icon() {
		return 'mf-widget-icon icon-metform_select';
	}
    
	public function get_title() {
		return esc_html__( 'Select', 'metform' );
    }

	public function has_widget_inner_wrapper(): bool {
		return ! Plugin::$instance->experiments->is_feature_active('e_optimized_markup');
	}

    public function show_in_panel() {
        return 'metform-form' == get_post_type();
    }
    
    public function get_categories() {
		return [ 'metform' ];
	}
    
	public function get_keywords() {
        return ['metform', 'input', 'select', 'dropdown'];
    }

	public function get_help_url() {
        return 'https://wpmet.com/doc/form-widgets/#select';
    }

    protected function register_controls() {

		if ( $this->get_form_type() == 'quiz-form' && class_exists('\MetForm_Pro\Base\Package') ) {
			$this->start_controls_section(
				'quiz_section',
				[
					'tab' => Controls_Manager::TAB_CONTENT,
					'label' => esc_html__( 'Content', 'metform' ),
				]
			);

			$this->quiz_controls(['select']);

		} else {
			$this->start_controls_section(
				'content_section',
				[
					'label' => esc_html__( 'Content', 'metform' ),
					'tab' => Controls_Manager::TAB_CONTENT,
				]
			);

			$this->input_content_controls();

			$input_fields = new Repeater();

			$input_fields->add_control(
				'mf_input_option_text', [
					'label' => esc_html__( 'Input Field Text', 'metform' ),
					'type' => Controls_Manager::TEXT,
					'default' => esc_html__( 'Input Text' , 'metform' ),
					'label_block' => true,
					'description' => esc_html__('Select list text that will be show to user.', 'metform'),
				]
			);

			$input_fields->add_control(
				'mf_input_option_value', [
					'label' => esc_html__( 'Input Field Value', 'metform' ),
					'type' => Controls_Manager::TEXT,
					'default' => esc_html__( 'Input Value' , 'metform' ),
					'label_block' => true,
					'description' => esc_html__('Select list value that will be store/mail to desired person.', 'metform'),
				]
			);

			$input_fields->add_control(
				'mf_input_option_status', [
					'label' => esc_html__( 'Status', 'metform' ),
					'type' => Controls_Manager::SELECT,
					'default' => '',
					'options' => [
						'' => esc_html__( 'Enable', 'metform' ),
						'disabled'  => esc_html__( 'Disable', 'metform' ),
					],
					'description' => esc_html__('Want to make a option? which user can see the option but can\'t select it. make it disable.', 'metform'),
				]
			);

			$input_fields->add_control(
				'mf_input_option_selected', [
					'label' => esc_html__( 'Select it default ? ', 'metform' ),
					'type' => Controls_Manager::SELECT,
					'default' => '',
					'options' => [
						'selected' => esc_html__( 'Yes', 'metform' ),
						''  => esc_html__( 'No', 'metform' ),
					],
					'description' => esc_html__('Make this option default selected', 'metform'),
				]
			);

			$this->add_control(
				'mf_input_data_type',
				[
					'label'     => esc_html__('Data Type', 'metform'),
					'type'      => Controls_Manager::SELECT,
					'options'   => [
						'custom'	=> esc_html__('Custom', 'metform'),
						'csv'		=> esc_html__('CSV File', 'metform')
					],
					'default'   => 'custom'
				]
			);
			
			$this->add_control(
				'mf_input_list',
				[
					'label' => esc_html__( 'Dropdown List', 'metform' ),
					'type' => Controls_Manager::REPEATER,
					'fields' => $input_fields->get_controls(),
					'title_field' => '{{{ mf_input_option_text }}}',
					'default' => [
						[
							'mf_input_option_text' => 'Item 1',
							'mf_input_option_value' => 'value-1',
							'mf_input_option_status' => '',
						],
						[
							'mf_input_option_text' => 'Item 2',
							'mf_input_option_value' => 'value-2',
							'mf_input_option_status' => '',
						],
						[
							'mf_input_option_text' => 'Item 3',
							'mf_input_option_value' => 'value-3',
							'mf_input_option_status' => '',
						],
					],
					'description' => esc_html__('You can add/edit here your selector options.', 'metform'),
					'condition' => [
						'mf_input_data_type'   => 'custom',
					],
				'frontend_available' => true
				]
			);

			$this->add_control(
				'mf_input_csv_type',
				[
					'label'     => esc_html__('File Type', 'metform'),
					'type'      => Controls_Manager::SELECT,
					'options'   => [
						'file'		=> esc_html__('Upload File', 'metform'),
						'url'		=> esc_html__('Remote File URL', 'metform'),
					],
					'default'   => 'file',
					'condition' => [
						'mf_input_data_type'   => 'csv',
					],
				]
			);

			$this->add_control(
				'mf_input_upload_csv',
				[
					'label'			=> esc_html__('Upload CSV File', 'metform'),
					'description'	=> esc_html__('CSV file must have format like: Label, Value, true/false(optional)', 'metform'),
					'type'      	=> Controls_Manager::MEDIA,
					'media_type'	=> [],
					'condition'		=> [
						'mf_input_data_type'	=> 'csv',
						'mf_input_csv_type'		=> 'file',
					]
				]
			);

			$this->add_control(
				'mf_input_csv_url',
				[
					'label'         => esc_html__('Enter a CSV File URL', 'metform'),
					'description'	=> esc_html__('CSV file must have format like: Label, Value, true/false(optional)', 'metform'),
					'type'          => Controls_Manager::URL,
					'show_external' => false,
					'label_block'   => true,
					'condition' => [
						'mf_input_data_type'	=> 'csv',
						'mf_input_csv_type'		=> 'url'
					]
				]
			);

		}

        $this->end_controls_section();

        $this->start_controls_section(
			'settings_section',
			[
				'label' => esc_html__( 'Settings', 'metform' ),
				'tab' => Controls_Manager::TAB_CONTENT,
			]
		);

		$this->input_setting_controls();

        $this->add_control(
            'mf_input_validation_type',
            [
                'label' => __( 'Validation Type', 'metform' ),
                'type' => \Elementor\Controls_Manager::HIDDEN,
                'default' => 'none',
            ]
        );

        $this->input_get_params_controls();

        $this->end_controls_section();

        if(class_exists('\MetForm_Pro\Base\Package')){
			$this->input_conditional_control();
		}

        if ( $this->get_form_type() == 'quiz-form' && class_exists('\MetForm_Pro\Base\Package') ) {
			$this->start_controls_section(
				'label_section',
				[
					'label' => esc_html__( 'Label', 'metform' ),
					'tab' => Controls_Manager::TAB_STYLE,
				]
			);

		} else {
			$this->start_controls_section(
				'label_section',
				[
					'label' => esc_html__( 'Label', 'metform' ),
					'tab' => Controls_Manager::TAB_STYLE,
					'conditions' => [
						'relation' => 'or',
						'terms' => [
							[
								'name' => 'mf_input_label_status',
								'operator' => '===',
								'value' => 'yes',
							],
							[
								'name' => 'mf_input_required',
								'operator' => '===',
								'value' => 'yes',
							],
						],
					],
				]
			);
		}

		$this->input_label_controls();

        $this->end_controls_section();

        $this->start_controls_section(
			'input_section',
			[
				'label' => esc_html__( 'Select', 'metform' ),
				'tab' => Controls_Manager::TAB_STYLE,
			]
        );

          $this->input_controls();

        $this->end_controls_section();

        $this->start_controls_section(
			'options_section',
			[
				'label' => esc_html__( 'Options Wrapper', 'metform' ),
				'tab' => Controls_Manager::TAB_STYLE,
			]
        );

		$this->add_responsive_control(
			'mf_select_options_border_radius',
			[
				'label' => esc_html__( 'Border Radius', 'metform' ),
				'type' => Controls_Manager::SLIDER,
				'size_units' => ['px','%'],
				'range' => [
					'px' => [
						'min' => 0,
						'max' => 100,
						'step' => 1,
					],
					'%' => [
						'min' => 0,
						'max' => 100,
					]
				],
				'default' => [
					'unit' => 'px',
					'size' => 0,
				],
				'selectors' => [
					'{{WRAPPER}} .mf-input-select .mf_select__menu' => 'border-radius: {{SIZE}}{{UNIT}}; overflow: auto;',
				],
			]
		);

        $this->add_group_control(
            Group_Control_Border::get_type(),
            [
                'name' => 'mf_select_options_border',
                'label' => esc_html__( 'Border', 'metform' ),
                'selector' => '{{WRAPPER}} .mf-input-select .mf_select__menu',
            ]
        );
        
		$this->add_group_control(
			Group_Control_Box_Shadow::get_type(),
			[
				'name' => 'mf_select_options_box_shadow',
				'label' => esc_html__( 'Box Shadow', 'metform' ),
                'selector' => '{{WRAPPER}} .mf-input-select .mf_select__menu',
			]
		);

        $this->end_controls_section();

	   $this->start_controls_section(
		'option_section',
		[
			'label' => esc_html__( 'Option', 'metform' ),
			'tab' => Controls_Manager::TAB_STYLE,
		]
		);

		$this->add_responsive_control(
			'mf_option_padding',
			[
				'label' => esc_html__( 'Padding', 'metform' ),
				'type' => Controls_Manager::DIMENSIONS,
				'size_units' => [ 'px', '%', 'em' ],
				'selectors' => [
					'{{WRAPPER}} .mf-input-select .mf_select__option' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
				],
			]
		);

		$this->add_responsive_control(
			'mf_option_margin',
			[
				'label' => esc_html__( 'Margin', 'metform' ),
				'type' => Controls_Manager::DIMENSIONS,
                'size_units' => [ 'px', '%', 'em' ],
				'selectors' => [
					'{{WRAPPER}} .mf-input-select .mf_select__option' => 'margin: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}}',
				],
			]
		);

		$this->add_responsive_control(
			'mf_select_option_border_radius',
			[
				'label' => esc_html__( 'Border Radius', 'metform' ),
				'type' => Controls_Manager::SLIDER,
				'size_units' => ['px','%'],
				'range' => [
					'px' => [
						'min' => 0,
						'max' => 100,
						'step' => 1,
					],
					'%' => [
						'min' => 0,
						'max' => 100,
					]
				],
				'default' => [
					'unit' => 'px',
					'size' => 0,
				],
				'selectors' => [
					'{{WRAPPER}} .mf-input-select .mf_select__option' => 'border-radius: {{SIZE}}{{UNIT}}; overflow: auto;',
				],
			]
		);

          $this->add_group_control(
            Group_Control_Border::get_type(),
            [
                'name' => 'mf_select_option_border',
                'label' => esc_html__( 'Border', 'metform' ),
                'selector' => '{{WRAPPER}} .mf-input-select .mf_select__option',
            ]
          );

		$this->start_controls_tabs( 'mf_select_option_style' );

		$this->start_controls_tab(
		    'mf_select_option_tabnormal',
		    [
			   'label' =>esc_html__( 'Normal', 'metform' ),
		    ]
		);
  
		$this->add_control(
		    'mf_select_option_colornormal',
		    [
			   'label' => esc_html__( 'Color', 'metform' ),
			   'type' => Controls_Manager::COLOR,
			   'global' => [
				'default' => \Elementor\Core\Kits\Documents\Tabs\Global_Colors::COLOR_PRIMARY,
				],
			   'selectors' => [
				  '{{WRAPPER}} .mf-input-select .mf_select__option' => 'color: {{VALUE}}',
			   ],
			   'default' => '#000000',
		    ]
		);
  
		$this->add_group_control(
		    Group_Control_Background::get_type(),
		    [
			   'name' => 'mf_select_option_backgroundnormal',
			   'label' => esc_html__( 'Background', 'metform' ),
			   'types' => [ 'classic', 'gradient' ],
			   'selector' => '{{WRAPPER}} .mf-input-select .mf_select__option',
		    ]
		);
	  
		$this->end_controls_tab();
  
		$this->start_controls_tab(
		    'mf_select_option_tabhover',
		    [
			   'label' =>esc_html__( 'Hover', 'metform' ),
		    ]
		);
  
		$this->add_control(
		    'mf_select_option_colorhover',
		    [
			   'label' => esc_html__( 'Color', 'metform' ),
			   'type' => Controls_Manager::COLOR,
			   'global' => [
				'default' => \Elementor\Core\Kits\Documents\Tabs\Global_Colors::COLOR_PRIMARY,
				],
			   'selectors' => [
				  '{{WRAPPER}} .mf-input-select .mf_select__option:hover' => 'color: {{VALUE}}',
			   ],
			   'default' => '#000000',
		    ]
		);
  
		$this->add_group_control(
		    Group_Control_Background::get_type(),
		    [
			   'name' => 'mf_select_option_backgroundhover',
			   'label' => esc_html__( 'Background', 'metform' ),
			   'types' => [ 'classic', 'gradient' ],
			   'selector' => '{{WRAPPER}} .mf-input-select .mf_select__option:hover, {{WRAPPER}} .mf-input-select .mf_select__option.mf_select__option--is-focused',
		    ]
		);
	  
		$this->end_controls_tab();
  
		$this->start_controls_tab(
		    'mf_select_option_tabactive',
		    [
			   'label' =>esc_html__( 'Selected', 'metform' ),
		    ]
		);
  
		$this->add_control(
		    'mf_select_option_coloractive',
		    [
			   'label' => esc_html__( 'Color', 'metform' ),
			   'type' => Controls_Manager::COLOR,
			   'global' => [
				'default' => \Elementor\Core\Kits\Documents\Tabs\Global_Colors::COLOR_PRIMARY,
				],
			   'selectors' => [
				  '{{WRAPPER}} .mf-input-select .mf_select__option.mf_select__option--is-selected' => 'color: {{VALUE}}',
			   ],
			   'default' => '#000000',
		    ]
		);
  
		$this->add_group_control(
		    Group_Control_Background::get_type(),
		    [
			   'name' => 'mf_select_option_backgroundactive',
			   'label' => esc_html__( 'Background', 'metform' ),
			   'types' => [ 'classic', 'gradient' ],
			   'selector' => '{{WRAPPER}} .mf-input-select .mf_select__option.mf_select__option--is-selected',
		    ]
		);
	  
		$this->end_controls_tab();
		
		$this->end_controls_tabs();

	   $this->end_controls_section();

        $this->start_controls_section(
			'placeholder_section',
			[
				'label' => esc_html__( 'Place Holder', 'metform' ),
				'tab' => Controls_Manager::TAB_STYLE,
			]
		);
		
		$this->input_place_holder_controls();

		$this->end_controls_section();

        $this->start_controls_section(
			'help_text_section',
			[
				'label' => esc_html__( 'Help Text', 'metform' ),
                'tab' => Controls_Manager::TAB_STYLE,
                'condition' => [
					'mf_input_help_text!' => ''
				]
			]
		);
		
		$this->input_help_text_controls();

        $this->end_controls_section();

        $this->insert_pro_message();
	}

	/**
	 * Maximum CSV payload size we are willing to read, in bytes.
	 */
	const MF_CSV_MAX_BYTES = 524288;

	/**
	 * Maximum number of option rows we build from a CSV.
	 */
	const MF_CSV_MAX_ROWS = 2000;

	/**
	 * Rejects URLs that resolve to a loopback, private or reserved address.
	 *
	 * wp_safe_remote_get() alone is not enough on our supported WordPress
	 * versions: wp_http_validate_url() still permits link-local hosts such as
	 * 169.254.169.254 on port 80, so the resolved IP is validated here too.
	 *
	 * @param string $url URL to check.
	 * @return bool True when the URL is safe to request.
	 */
	protected function mf_is_safe_csv_url( $url ) {
		$parts = wp_parse_url( $url );

		if ( empty( $parts['host'] ) || empty( $parts['scheme'] ) ) {
			return false;
		}

		if ( ! in_array( strtolower( $parts['scheme'] ), array( 'http', 'https' ), true ) ) {
			return false;
		}

		if ( isset( $parts['port'] ) && ! in_array( (int) $parts['port'], array( 80, 443 ), true ) ) {
			return false;
		}

		$host = trim( $parts['host'], '[]' );

		// Resolve the host so that a public name pointing at an internal
		// address is rejected as well.
		$ips = array();

		if ( filter_var( $host, FILTER_VALIDATE_IP ) ) {
			$ips[] = $host;
		} else {
			$records = function_exists( 'dns_get_record' ) ? @dns_get_record( $host, DNS_A | DNS_AAAA ) : array(); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged -- resolution failure is handled below.

			if ( ! empty( $records ) && is_array( $records ) ) {
				foreach ( $records as $record ) {
					if ( ! empty( $record['ip'] ) ) {
						$ips[] = $record['ip'];
					} elseif ( ! empty( $record['ipv6'] ) ) {
						$ips[] = $record['ipv6'];
					}
				}
			} else {
				$resolved = gethostbyname( $host );
				if ( $resolved !== $host ) {
					$ips[] = $resolved;
				}
			}
		}

		if ( empty( $ips ) ) {
			return false;
		}

		foreach ( $ips as $ip ) {
			if ( ! filter_var( $ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE ) ) {
				return false;
			}
		}

		return true;
	}

	/**
	 * Turns raw CSV text into an option array.
	 *
	 * @param string $body CSV text.
	 * @return array|false
	 */
	protected function mf_csv_body_to_array( $body ) {
		if ( ! is_string( $body ) || '' === trim( $body ) ) {
			return false;
		}

		if ( strlen( $body ) > self::MF_CSV_MAX_BYTES ) {
			$body = substr( $body, 0, self::MF_CSV_MAX_BYTES );
		}

		$lines = explode( "\n", $body );
		$lines = array_slice( $lines, 0, self::MF_CSV_MAX_ROWS );
		$data  = array_map( 'str_getcsv', $lines );

		// check if each array has 0 and 1 index
		foreach ( $data as $key => $value ) {
			if ( ! isset( $value[0] ) || ! isset( $value[1] ) ) {
				unset( $data[ $key ] );
			}
		}

		return $data;
	}

	/**
	 * Reads a CSV that lives in this site's media library straight from disk.
	 *
	 * Avoids issuing an HTTP request for a file we already own.
	 *
	 * @param string $url Attachment URL.
	 * @return array|false
	 */
	protected function mf_parse_local_csv_to_array( $url ) {
		$attachment_id = attachment_url_to_postid( $url );

		if ( ! $attachment_id ) {
			return false;
		}

		$path = get_attached_file( $attachment_id );

		if ( empty( $path ) || ! is_readable( $path ) ) {
			return false;
		}

		$size = filesize( $path );

		if ( false === $size || $size > self::MF_CSV_MAX_BYTES ) {
			return false;
		}

		$body = file_get_contents( $path ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- local attachment read, no HTTP involved.

		return $this->mf_csv_body_to_array( $body );
	}

	/**
	 * Fetches and parses a remote CSV.
	 *
	 * Only users who may already inject arbitrary markup are allowed to make
	 * the site issue an outbound request, and the target is restricted to
	 * public http(s) addresses on standard ports with redirects disabled.
	 *
	 * @param string $url CSV URL.
	 * @return array|false
	 */
	protected function mf_parse_csv_to_array( $url ) {
		if ( ! current_user_can( 'manage_options' ) && ! current_user_can( 'unfiltered_html' ) ) {
			return false;
		}

		if ( ! $this->mf_is_safe_csv_url( $url ) ) {
			return false;
		}

		$cache_key = 'mf_csv_' . md5( $url );
		$cached    = get_transient( $cache_key );

		if ( false !== $cached ) {
			return is_array( $cached ) ? $cached : false;
		}

		$response = wp_safe_remote_get(
			$url,
			array(
				'timeout'             => 5,
				'redirection'         => 0,
				'limit_response_size' => self::MF_CSV_MAX_BYTES,
				'reject_unsafe_urls'  => true,
			)
		);

		$data = false;

		if ( ! is_wp_error( $response ) && 200 === wp_remote_retrieve_response_code( $response ) ) {
			$content_type = wp_remote_retrieve_header( $response, 'content-type' );

			if ( is_array( $content_type ) ) {
				$content_type = reset( $content_type );
			}

			$content_type = strtolower( (string) $content_type );

			if ( '' === $content_type || 0 === strpos( $content_type, 'text/' ) ) {
				$data = $this->mf_csv_body_to_array( wp_remote_retrieve_body( $response ) );
			}
		}

		set_transient( $cache_key, ( false === $data ? 'invalid' : $data ), 5 * MINUTE_IN_SECONDS );

		return $data;
	}

    protected function render($instance = []) {
        $settings = $this->get_settings_for_display();
        $inputWrapStart = $inputWrapEnd = '';
        extract($settings);
        
		$render_on_editor = true;
        $is_edit_mode = 'metform-form' === get_post_type() && \Elementor\Plugin::$instance->editor->is_edit_mode();

		/**
		 * Loads the below markup on 'Editor' view, only when 'metform-form' post type
		 */
		if ( $is_edit_mode ):
			$inputWrapStart = '<div class="mf-form-wrapper"></div><script type="text" class="mf-template">return html`';
			$inputWrapEnd = '`</script>';
		endif;

        $class = (isset($settings['mf_conditional_logic_form_list']) ? 'mf-conditional-input' : '');
        
        $configData = [
            'message' 		=> $errorMessage 	= isset($mf_input_validation_warning_message) ? !empty($mf_input_validation_warning_message) ? $mf_input_validation_warning_message : esc_html__('This field is required.', 'metform') : esc_html__('This field is required.', 'metform'),
            'minLength'		=> isset($mf_input_min_length) ? $mf_input_min_length : 1,
            'maxLength'		=> isset($mf_input_max_length) ? $mf_input_max_length : '',
            'type'			=> isset($mf_input_validation_type) ? $mf_input_validation_type : '',
            'required'		=> isset($mf_input_required) && $mf_input_required == 'yes' ? true : false,
        ];

	   if(!$is_edit_mode && isset($mf_quiz_point) && class_exists('\MetForm_Pro\Base\Package')){
		$answer_list = isset($mf_input_list) ? array_values(array_filter($mf_input_list, function($item){
			if(isset($item['mf_quiz_question_answer']) && !empty($item['mf_quiz_question_answer'])){
				return $item["mf_input_option_value"];
			}
			return false;
		})) : array();

		$answers = count($answer_list) > 0 ? array_column($answer_list, 'mf_input_option_value') : array();
		$answer = count($answers) > 0 ? $answers[count($answers) - 1] : "";
		$quizData = array("answer" => $answer, "correctPoint" => esc_attr($mf_quiz_point ?? 0), "incorrectPoint" => esc_attr($mf_quiz_negative_point ?? 0));
	 }


        $mf_default_input_list = array();
        $mf_input_list_array = array();

		// Checking data type
		if($mf_input_data_type === 'custom') {
			foreach ($mf_input_list as $key => $value):
				$mf_input_list_array[$key] = array();
				$mf_input_list_array[$key]['label'] = $value['mf_input_option_text'];
				$mf_input_list_array[$key]['value'] = $value['mf_input_option_value'];
				$mf_input_list_array[$key]['isDisabled'] = $value['mf_input_option_status'] == "disabled" ? true : false ;

				if ( $value['mf_input_option_selected'] ) $mf_default_input_list = $mf_input_list_array[$key];
			endforeach;
            $mf_input_list = $mf_input_list_array;
		} elseif($mf_input_data_type === 'csv') {
			$local_url  = !empty($mf_input_upload_csv['url']) ? $mf_input_upload_csv['url'] : '';
			$remote_url = !empty($mf_input_csv_url['url']) ? $mf_input_csv_url['url'] : '';

			// Fall back to whichever source is actually set when the stored
			// setting is missing (older forms saved before this field existed).
			$csv_type = !empty($mf_input_csv_type) ? $mf_input_csv_type : ( '' !== $remote_url ? 'url' : 'file' );

			$data = false;

			if ( 'url' === $csv_type && '' !== $remote_url ) {
				// Remote address: capability checked and host/port validated.
				$data = $this->mf_parse_csv_to_array( $remote_url );
			} elseif ( '' !== $local_url ) {
				// Media library file: read from disk, no HTTP request needed.
				$data = $this->mf_parse_local_csv_to_array( $local_url );
			}
			if(!empty($data)) {
				foreach ($data as $key => $value) {
					$mf_input_list_array[$key] = array();
					$mf_input_list_array[$key]['label'] = trim($value[0]);
					$mf_input_list_array[$key]['value'] = trim($value[1]);
					$mf_input_list_array[$key]['isDisabled'] = !empty($value[2]) && trim($value[2]) == 'true' ? true : false;
				}
				$mf_input_list = $mf_input_list_array;
			}
		}

		// If csv is malformed
		if(empty($mf_input_list_array) && $mf_input_data_type === 'csv') {
			esc_html_e('Your CSV data is not formatted properly. CSV file must have format like: Label, Value, true/false(optional) default true', 'metform');
			return;
		}
		?>

		<?php Util::metform_content_renderer($inputWrapStart); ?>

		<div className="mf-input-wrapper">
			<?php if ( 'yes' == $mf_input_label_status ): ?>
				<label className="mf-input-label" htmlFor="mf-input-select-<?php echo Util::esc_mflt_attr( $this->get_id() ); ?>">
					<?php echo Util::esc_mflt_react_entity($mf_input_label, $render_on_editor ); ?>
					<span className="mf-input-required-indicator"><?php echo esc_html( ($mf_input_required === 'yes') ? '*' : '' );?></span>
				</label>
            <?php endif; ?>

            <${props.Select}
                className=${"mf-input mf-input-select <?php echo Util::esc_mflt_attr($class); ?> " + ( validation.errors['<?php echo Util::esc_mflt_attr($mf_input_name); ?>'] ? 'mf-invalid' : '' )}
                classNamePrefix="mf_select"
                name="<?php echo Util::esc_mflt_attr($mf_input_name); ?>"
                placeholder="<?php echo Util::esc_mflt_react_entity( $mf_input_placeholder, $render_on_editor, 'attr' ); ?>"
                isSearchable=${false}
                options=${<?php echo Util::esc_mflt_json($mf_input_list_array); ?>}
                value=${parent.getValue("<?php echo Util::esc_mflt_attr($mf_input_name); ?>") ? <?php echo Util::esc_mflt_json($mf_input_list); ?>.filter(item => item.value === parent.getValue("<?php echo Util::esc_mflt_attr($mf_input_name); ?>"))[0] : <?php echo Util::esc_mflt_json( $mf_default_input_list ); ?>}
                onChange=${(e)=> parent.handleSelect(e, "<?php echo Util::esc_mflt_attr( $mf_input_name ); ?>")}
                ref=${() => {
				<?php if ( isset($quizData) && ($quizData['correctPoint'] != 0 || $quizData['incorrectPoint'] != 0) ) { ?>
					!parent.state.answers["<?php echo Util::esc_mflt_attr($mf_input_name); ?>"] && (
					parent.state.answers["<?php echo Util::esc_mflt_attr($mf_input_name); ?>"] = <?php echo Util::esc_mflt_json($quizData); ?>)
				<?php } ?>
                    register("<?php echo Util::esc_mflt_attr($mf_input_name); ?>", parent.activateValidation(<?php echo Util::esc_mflt_json($configData); ?>));
                    if ( parent.getValue("<?php echo Util::esc_mflt_attr($mf_input_name); ?>") === '' && <?php echo (count($mf_default_input_list) > 0) ? 'true' : 'false'; ?> ) {
				    parent.setValue( '<?php echo Util::esc_mflt_attr($mf_input_name); ?>', <?php echo Util::esc_mflt_js_string( count( $mf_default_input_list ) > 0 ? $mf_default_input_list['value'] : '' ); ?>, true );
                        parent.handleChange({
                            target: {
                                name: '<?php echo Util::esc_mflt_attr($mf_input_name); ?>',
                                value: <?php echo Util::esc_mflt_js_string( count( $mf_default_input_list ) > 0 ? $mf_default_input_list['value'] : '' ); ?>
                            }
                        });
                    }
                }}
                />

            <?php if ( !$is_edit_mode ) : ?>
				<${validation.ErrorMessage}
					errors=${validation.errors}
					name="<?php echo Util::esc_mflt_attr( $mf_input_name ); ?>"
					as=${html`<span className="mf-error-message"></span>`}
					/>
			<?php endif; ?>
			<?php echo ('' !== trim($mf_input_help_text) ? sprintf('<span className="mf-input-help"> %s </span>', Util::esc_mflt_react_entity(trim($mf_input_help_text), $render_on_editor)) : ''); ?>
		</div>

		<?php Util::metform_content_renderer($inputWrapEnd); ?>

		<?php
	}
}
