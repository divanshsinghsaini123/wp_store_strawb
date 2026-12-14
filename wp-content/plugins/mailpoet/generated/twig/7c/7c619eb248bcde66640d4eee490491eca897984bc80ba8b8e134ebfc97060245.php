<?php

if (!defined('ABSPATH')) exit;


use MailPoetVendor\Twig\Environment;
use MailPoetVendor\Twig\Error\LoaderError;
use MailPoetVendor\Twig\Error\RuntimeError;
use MailPoetVendor\Twig\Extension\CoreExtension;
use MailPoetVendor\Twig\Extension\SandboxExtension;
use MailPoetVendor\Twig\Markup;
use MailPoetVendor\Twig\Sandbox\SecurityError;
use MailPoetVendor\Twig\Sandbox\SecurityNotAllowedTagError;
use MailPoetVendor\Twig\Sandbox\SecurityNotAllowedFilterError;
use MailPoetVendor\Twig\Sandbox\SecurityNotAllowedFunctionError;
use MailPoetVendor\Twig\Source;
use MailPoetVendor\Twig\Template;

/* newsletter/templates/components/save.hbs */
class __TwigTemplate_fabd1248ff21b91584686f92b4c5275cf43b599b650065f182e5564d092d10e5 extends Template
{
    private $source;
    private $macros = [];

    public function __construct(Environment $env)
    {
        parent::__construct($env);

        $this->source = $this->getSourceContext();

        $this->parent = false;

        $this->blocks = [
        ];
    }

    protected function doDisplay(array $context, array $blocks = [])
    {
        $macros = $this->macros;
        // line 1
        yield "<div class=\"mailpoet_save_wrapper {{ wrapperClass }}\">
{{#if isWoocommerceTransactional}}
    <div class=\"mailpoet_save_button_group\">
        <input type=\"button\" name=\"save\" value=\"";
        // line 4
        yield $this->extensions['MailPoet\Twig\I18n']->translate("Save");
        yield "\" class=\"button button-primary mailpoet_save_button\" />
    </div>
    <div class=\"clearfix\"></div>
    <div class=\"mailpoet_editor_messages\">
        <div class=\"mailpoet_save_error\" aria-live=\"polite\"></div>
        <div class=\"mailpoet_editor_last_saved\">
            &nbsp;
            <span class=\"mailpoet_autosaved_message mailpoet_hidden\">";
        // line 11
        yield $this->extensions['MailPoet\Twig\I18n']->translate("Autosaved");
        yield "</span>
            <span class=\"mailpoet_autosaved_at mailpoet_hidden\"></span>
        </div>
    </div>
    <div class=\"clearfix\"></div>
    <div class=\"mailpoet_save_woocommerce_customizer_disabled{{#if woocommerceCustomizerEnabled}} mailpoet_hidden{{/if}}\">
      <div class=\"mailpoet_save_woocommerce_error\">";
        // line 17
        yield $this->extensions['MailPoet\Twig\I18n']->translate("The usage of this email template for your WooCommerce emails is not yet activated.");
        yield "</div>
      <input type=\"button\" name=\"activate_wc_customizer\" value=\"";
        // line 18
        yield $this->extensions['MailPoet\Twig\I18n']->translate("Activate now");
        yield "\" class=\"button button-primary mailpoet_save_activate_wc_customizer_button\" style=\"margin-top: 17px\">
    </div>
{{else if isAutomationEmail}}
    <input type=\"button\" name=\"preview\" class=\"button mailpoet_show_preview mailpoet_hidden\" value=\"";
        // line 21
        yield $this->extensions['MailPoet\Twig\I18n']->translate("Preview");
        yield "\" />
    <input type=\"button\" name=\"save\" value=\"";
        // line 22
        yield $this->extensions['MailPoet\Twig\I18n']->translate("Save");
        yield "\" class=\"button button-primary mailpoet_save_go_to_automation mailpoet_hidden\" />
{{else if isTemplate}}
    <input type=\"button\" name=\"preview\" class=\"button mailpoet_show_preview\" value=\"";
        // line 24
        yield $this->extensions['MailPoet\Twig\I18n']->translate("Preview");
        yield "\" />
    <input type=\"button\" name=\"save\" value=\"";
        // line 25
        yield $this->extensions['MailPoet\Twig\I18n']->translate("Save template");
        yield "\" class=\"button button-primary mailpoet_save_edited_template\" />
    <div class=\"clearfix\"></div>
    <div class=\"mailpoet_editor_messages\">
        <div class=\"mailpoet_save_error\" aria-live=\"polite\"></div>
        <div class=\"mailpoet_editor_last_saved\">
            &nbsp;
            <span class=\"mailpoet_autosaved_message mailpoet_hidden\">";
        // line 31
        yield $this->extensions['MailPoet\Twig\I18n']->translate("Autosaved");
        yield "</span>
            <span class=\"mailpoet_autosaved_at mailpoet_hidden\"></span>
        </div>
    </div>
{{else if isConfirmationEmailTemplate}}
  <div class=\"mailpoet_editor_confirmation_email_section\">
    <div class=\"mailpoet_save_button_group\">
      <input type=\"button\" name=\"preview\" value=\"";
        // line 38
        yield $this->extensions['MailPoet\Twig\I18n']->translate("Preview");
        yield "\" class=\"button mailpoet_show_preview\" />
      <input type=\"button\" name=\"save\" value=\"";
        // line 39
        yield $this->extensions['MailPoet\Twig\I18n']->translate("Save");
        yield "\" class=\"button button-primary mailpoet_save_button\" />
    </div>
    <div class=\"clearfix\"></div>
    <div class=\"mailpoet_editor_messages_confirmation_email\">
      <div class=\"mailpoet_save_error\" aria-live=\"polite\"></div>
      <div class=\"mailpoet_editor_last_saved\">
        &nbsp;
        <span class=\"mailpoet_autosaved_message mailpoet_hidden\">";
        // line 46
        yield $this->extensions['MailPoet\Twig\I18n']->translate("Autosaved");
        yield "</span>
        <span class=\"mailpoet_autosaved_at\"></span>
      </div>
    </div>
    <div class=\"clearfix\"></div>
    <div class=\"mailpoet_save_confirmation_email_disabled{{#if confirmationEmailCustomizerEnabled}} mailpoet_hidden{{/if}}\">
      <div class=\"mailpoet_save_woocommerce_error\">";
        // line 52
        yield $this->extensions['MailPoet\Twig\I18n']->translate("The usage of this email template for your Confirmation emails is not yet activated.");
        yield "</div>
      <input type=\"button\" name=\"activate_confirmation_email_customizer\" value=\"";
        // line 53
        yield $this->extensions['MailPoet\Twig\I18n']->translate("Activate now");
        yield "\" class=\"button button-primary mailpoet_save_activate_confirmation_email_customizer_button\" style=\"margin-top: 17px\">
    </div>
  </div>
{{else}}
    <input type=\"button\" name=\"preview\" class=\"button mailpoet_show_preview\" value=\"";
        // line 57
        yield $this->extensions['MailPoet\Twig\I18n']->translate("Preview");
        yield "\" />
    <input type=\"button\" name=\"next\" value=\"";
        // line 58
        yield $this->extensions['MailPoet\Twig\I18n']->translate("Next");
        yield "\" class=\"button button-primary mailpoet_save_next\" />
    <div class=\"mailpoet_button_group mailpoet_save_button_group\">
        <input type=\"button\" name=\"save\" value=\"";
        // line 60
        yield $this->extensions['MailPoet\Twig\I18n']->translate("Save");
        yield "\" class=\"button button-primary mailpoet_save_button\" /><button class=\"button button-primary mailpoet_save_show_options\" data-automation-id=\"newsletter_save_options_toggle\" ><span class=\"dashicons mailpoet_save_show_options_icon\"></span></button>
    </div>
    <div class=\"clearfix\"></div>
    <div class=\"mailpoet_editor_messages\">
        <div class=\"mailpoet_save_error\" aria-live=\"polite\"></div>
        <div class=\"mailpoet_editor_last_saved\">
            &nbsp;
            <span class=\"mailpoet_autosaved_message mailpoet_hidden\">";
        // line 67
        yield $this->extensions['MailPoet\Twig\I18n']->translate("Autosaved");
        yield "</span>
            <span class=\"mailpoet_autosaved_at mailpoet_hidden\"></span>
        </div>
    </div>
    <ul class=\"mailpoet_save_options mailpoet_hidden\">
        <li class=\"mailpoet_save_option\"><a href=\"javascript:;\" class=\"mailpoet_save_template\" data-automation-id=\"newsletter_save_as_template_option\">";
        // line 72
        yield $this->extensions['MailPoet\Twig\I18n']->translate("Save as new template");
        yield "</a></li>
        <li class=\"mailpoet_save_option\"><a href=\"javascript:;\" class=\"mailpoet_save_export\">";
        // line 73
        yield $this->extensions['MailPoet\Twig\I18n']->translate("Export as template");
        yield "</a></li>
    </ul>
    <div class=\"clearfix\"></div>
    <div class=\"mailpoet_save_as_template_container mailpoet_hidden\">
        <p><b class=\"mailpoet_save_as_template_title\">";
        // line 77
        yield $this->extensions['MailPoet\Twig\I18n']->translate("Save as new template");
        yield "</b></p>
        <p><input type=\"text\" name=\"template_name\" value=\"\" placeholder=\"";
        // line 78
        yield $this->extensions['MailPoet\Twig\I18n']->translate("Insert template name");
        yield "\" class=\"mailpoet_input mailpoet_save_as_template_name\" /></p>
        <p><input type=\"button\" name=\"save_as_template\" value=\"";
        // line 79
        yield $this->extensions['MailPoet\Twig\I18n']->translate("Save as new template");
        yield "\" class=\"button button-primary mailpoet_button_full mailpoet_save_as_template\" data-automation-id=\"newsletter_save_as_template_button\" /></p>
    </div>
    <div class=\"mailpoet_export_template_container mailpoet_hidden\">
        <p><b class=\"mailpoet_export_template_title\">";
        // line 82
        yield $this->extensions['MailPoet\Twig\I18n']->translate("Export template");
        yield "</b></p>
        <p><input type=\"text\" name=\"export_template_name\" value=\"\" placeholder=\"";
        // line 83
        yield $this->extensions['MailPoet\Twig\I18n']->translate("Template name");
        yield "\" class=\"mailpoet_input mailpoet_export_template_name\" /></p>
        <p><input type=\"button\" name=\"export_template\" value=\"";
        // line 84
        yield $this->extensions['MailPoet\Twig\I18n']->translate("Export template");
        yield "\" class=\"button button-primary mailpoet_button_full mailpoet_export_template\" /></p>
    </div>
{{/if}}
</div>
";
        return; yield '';
    }

    /**
     * @codeCoverageIgnore
     */
    public function getTemplateName()
    {
        return "newsletter/templates/components/save.hbs";
    }

    /**
     * @codeCoverageIgnore
     */
    public function isTraitable()
    {
        return false;
    }

    /**
     * @codeCoverageIgnore
     */
    public function getDebugInfo()
    {
        return array (  198 => 84,  194 => 83,  190 => 82,  184 => 79,  180 => 78,  176 => 77,  169 => 73,  165 => 72,  157 => 67,  147 => 60,  142 => 58,  138 => 57,  131 => 53,  127 => 52,  118 => 46,  108 => 39,  104 => 38,  94 => 31,  85 => 25,  81 => 24,  76 => 22,  72 => 21,  66 => 18,  62 => 17,  53 => 11,  43 => 4,  38 => 1,);
    }

    public function getSourceContext()
    {
        return new Source("", "newsletter/templates/components/save.hbs", "/home/runner/work/mailpoet/mailpoet/mailpoet/views/newsletter/templates/components/save.hbs");
    }
}
