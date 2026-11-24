<?php


declare (strict_types=1);
namespace Drupal\miniorange_oauth_client\Entity;

use Drupal\Core\Config\Entity\ConfigEntityBase;
use Drupal\miniorange_oauth_client\ClientConfigInterface;
use Drupal\miniorange_oauth_client\Utilities;
use ReflectionClass;
use ReflectionProperty;

/**
 * Defines the client config entity type.
 *
 * @ConfigEntityType(
 *   id = "client_config",
 *   label = @Translation("Client Config"),
 *   label_collection = @Translation("Client Configs"),
 *   label_singular = @Translation("client config"),
 *   label_plural = @Translation("client configs"),
 *   label_count = @PluralTranslation(
 *     singular = "@count client config",
 *     plural = "@count client configs",
 *   ),
 *   handlers = {
 *     "list_builder" = "Drupal\miniorange_oauth_client\ClientConfigListBuilder",
 *     "form" = {
 *       "add" = "Drupal\miniorange_oauth_client\Form\ClientConfigForm",
 *       "edit" = "Drupal\miniorange_oauth_client\Form\ClientConfigForm",
 *       "delete" = "Drupal\Core\Entity\EntityDeleteForm",
 *       "attr_mapping_form" = "Drupal\miniorange_oauth_client\Form\AttributeMappingForm",
 *       "sign_in_settings_form" = "Drupal\miniorange_oauth_client\Form\ProviderSpecificSignInSettingsForm"
 *     },
 *   },
 *   config_prefix = "client_config",
 *   admin_permission = "administer client_config",
 *   links = {
 *     "collection" = "/admin/config/people/miniorange_oauth_client/client_config",
 *     "add-form" = "/admin/config/people/miniorange_oauth_client/client_config/add",
 *     "edit-form" = "/admin/config/people/miniorange_oauth_client/client_config/{client_config}",
 *     "delete-form" = "/admin/config/people/miniorange_oauth_client/client_config/{client_config}/delete",
 *     "attr-mapping-edit-form" = "/admin/config/people/miniorange_oauth_client/attribute_mapping/{client_config}",
 *     "sign-in-settings-form" = "/admin/config/people/miniorange_oauth_client/provider_sign_in_settings/{client_config}",
 *   },
 *   entity_keys = {
 *     "id" = "id",
 *     "client_app" = "client_app",
 *     "client_id" = "client_id",
 *     "client_secret" = "client_secret",
 *     "app_name" = "app_name",
 *     "display_name" = "display_name",
 *     "scope" = "scope",
 *     "authorize_endpoint" = "authorize_endpoint",
 *     "access_token_ep" = "access_token_ep",
 *     "user_info_ep" = "user_info_ep",
 *     "jkws_uri" = "jkws_uri",
 *     "authentication_method" = "authentication_method",
 *     "enable_grant_type" = "grant_type_enabled",
 *     "login_flow_type" = "login_flow_type",
 *     "enable_login_with_oauth" = "enable_login_with_oauth",
 *     "display_login_link" = "display_login_link",
 *     "auto_create_user" = "auto_create_user",
 *     "redirect_unregister" = "redirect_unregister",
 *     "create_disable_user" = "create_disable_user",
 *     "redirect_disable" = "redirect_disable",
 *     "redirect_anonymous" = "redirect_anonymous",
 *     "redirect_after_login" = "redirect_after_login",
 *     "same_page_after_logout" = "same_page_after_logout",
 *     "single_logout_url" = "single_logout_url",
 *     "send_id_token_in_slo_request" = "send_id_token_in_slo_request",
 *     "attribute_mapping" = "attribute_mapping",
 *     "role_mapping" = "role_mapping",
 *     "profile_mapping" = "profile_mapping",
 *     "group_mapping" = "group_mapping"
 *   },
 *   config_export = {
 *     "id",
 *     "client_app",
 *     "client_id",
 *     "client_secret",
 *     "app_name",
 *     "display_name",
 *     "scope",
 *     "authorize_endpoint",
 *     "access_token_ep",
 *     "user_info_ep",
 *     "jkws_uri",
 *     "authentication_method",
 *     "enable_grant_type",
 *     "login_flow_type",
 *     "enable_login_with_oauth",
 *     "display_login_link",
 *     "auto_create_user",
 *     "redirect_unregister",
 *     "create_disable_user",
 *     "redirect_disable",
 *     "redirect_anonymous",
 *     "redirect_after_login",
 *     "same_page_after_logout",
 *     "single_logout_url",
 *     "send_id_token_in_slo_request",
 *     "attribute_mapping",
 *     "role_mapping",
 *     "profile_mapping",
 *     "group_mapping"
 *   },
 * )
 */
final class ClientConfig extends ConfigEntityBase implements ClientConfigInterface
{
    public ?string $id;
    public ?string $client_app;
    public ?string $client_secret;
    public ?string $client_id;
    public ?string $app_name;
    public ?string $display_name;
    public ?string $scope;
    public ?string $authorize_endpoint;
    public ?string $access_token_ep;
    public ?string $user_info_ep;
    public ?string $jkws_uri;
    public ?string $authentication_method;
    public ?string $enable_grant_type;
    public ?string $login_flow_type;
    public ?bool $enable_login_with_oauth;
    public ?bool $display_login_link;
    public ?bool $auto_create_user = true;
    public ?string $redirect_unregister;
    public ?bool $create_disable_user;
    public ?string $redirect_disable;
    public ?string $redirect_anonymous;
    public ?string $redirect_after_login;
    public ?bool $same_page_after_logout;
    public ?string $single_logout_url;
    public ?bool $send_id_token_in_slo_request;
    public mixed $attribute_mapping;
    public mixed $role_mapping;
    public mixed $profile_mapping;
    public mixed $group_mapping;
    public function __construct(array $xS, $bZ)
    {
        $this->attribute_mapping = (new AttributeMapping())->setList($xS["\x61\164\164\162\151\142\165\x74\x65\137\155\141\160\x70\151\x6e\147"] ?? []);
        $this->role_mapping = (new RoleMapping())->setList($xS["\162\157\154\145\137\155\x61\x70\160\151\x6e\147"] ?? []);
        $this->profile_mapping = (new ProfileMapping())->setList($xS["\160\162\x6f\146\x69\x6c\x65\x5f\x6d\x61\160\160\151\156\x67"] ?? []);
        $this->group_mapping = (new GroupMapping())->setList($xS["\x67\x72\x6f\x75\x70\x5f\x6d\x61\x70\160\x69\156\x67"] ?? []);
        unset($xS["\141\164\x74\x72\151\142\165\x74\x65\137\x6d\141\x70\x70\x69\156\x67"]);
        unset($xS["\162\157\154\x65\137\x6d\x61\160\x70\x69\x6e\x67"]);
        unset($xS["\x70\x72\x6f\146\151\154\x65\137\155\141\x70\160\x69\156\147"]);
        unset($xS["\x67\162\157\165\x70\137\155\141\160\x70\151\x6e\147"]);
        parent::__construct($xS, $bZ);
    }
    public function getClientApp() : ?string
    {
        return $this->client_app;
    }
    public function getClientSecret() : ?string
    {
        $kj = \Drupal::config("\x6d\151\x6e\x69\157\x72\x61\156\147\145\x5f\157\141\x75\x74\150\x5f\143\x6c\151\145\x6e\x74\56\x73\x65\x74\x74\x69\156\147\163")->get("\x6d\151\156\x69\x6f\x72\x61\x6e\x67\x65\137\157\141\x75\x74\150\x5f\143\154\x69\145\156\164\137\x63\x75\163\164\157\x6d\x65\x72\137\x61\x64\x6d\151\x6e\x5f\x74\x6f\153\145\156");
        return Utilities::decrypt_data($this->client_secret, $kj);
    }
    public function getClientId() : ?string
    {
        return $this->client_id;
    }
    public function getAppName() : ?string
    {
        return $this->app_name;
    }
    public function getDisplayName() : ?string
    {
        return $this->display_name;
    }
    public function getScope() : ?string
    {
        return $this->scope;
    }
    public function getAuthorizeEndpoint() : ?string
    {
        return $this->authorize_endpoint;
    }
    public function getAccessTokenEp() : ?string
    {
        return $this->access_token_ep;
    }
    public function getUserInfoEp() : ?string
    {
        return $this->user_info_ep;
    }
    public function getJkwsUri() : ?string
    {
        return $this->jkws_uri;
    }
    public function getAuthenticationMethod() : ?string
    {
        return $this->authentication_method;
    }
    public function getEnableGrantType() : ?string
    {
        return $this->enable_grant_type;
    }
    public function getLoginFlowType() : ?string
    {
        return $this->login_flow_type;
    }
    public function getEnableLoginWithOauth() : ?bool
    {
        return $this->enable_login_with_oauth;
    }
    public function getDisplayLoginLink() : ?bool
    {
        return $this->display_login_link;
    }
    public function getAutoCreateUser() : ?bool
    {
        return $this->auto_create_user;
    }
    public function getRedirectUnregister() : ?string
    {
        return $this->redirect_unregister;
    }
    public function getCreateDisableUser() : ?bool
    {
        return $this->create_disable_user;
    }
    public function getRedirectDisable() : ?string
    {
        return $this->redirect_disable;
    }
    public function getRedirectAnonymous() : ?string
    {
        return $this->redirect_anonymous;
    }
    public function getRedirectAfterLogin() : ?string
    {
        return $this->redirect_after_login;
    }
    public function getSamePageAfterLogout() : ?bool
    {
        return $this->same_page_after_logout;
    }
    public function getSingleLogoutUrl() : ?string
    {
        return $this->single_logout_url;
    }
    public function getSendIdTokenInSloRequest() : ?bool
    {
        return $this->send_id_token_in_slo_request;
    }
    public function getAttributeMapping() : mixed
    {
        return $this->attribute_mapping;
    }
    public function getRoleMapping() : mixed
    {
        return $this->role_mapping;
    }
    public function getProfileMapping() : mixed
    {
        return $this->profile_mapping;
    }
    public function getGroupMapping() : mixed
    {
        return $this->group_mapping;
    }
    public function getList() : array
    {
        $NH = new ReflectionClass($this);
        $pV = $NH->getProperties(ReflectionProperty::IS_PRIVATE | ReflectionProperty::IS_PROTECTED | ReflectionProperty::IS_PUBLIC);
        $CE = [];
        foreach ($pV as $lR) {
            if (!($lR->getDeclaringClass()->getName() === __CLASS__)) {
                goto q0;
            }
            $CE[$lR->getName()] = is_object($lR->getValue($this)) ? $lR->getValue($this)->getList() : $lR->getValue($this);
            q0:
            sC:
        }
        Dn:
        return $CE;
    }
}
final class AttributeMapping
{
    public ?string $email_attribute = '';
    public ?string $username_attribute = '';
    public ?array $custom_attributes = [];
    public function setList(array $xS)
    {
        foreach ($xS as $T1 => $xj) {
            if (!($T1 === "\143\165\163\164\x6f\155\137\x61\x74\x74\x72\151\x62\x75\x74\x65\163")) {
                goto go;
            }
            $yg = [];
            foreach ($xj as $IV) {
                $yg[$IV["\x69\144"]] = $IV;
                Ze:
            }
            CV:
            $xj = $yg;
            go:
            $this->{$T1} = isset($xj) ? $xj : $this->{$T1};
            WS:
        }
        AZ:
        return $this;
    }
    public function getList()
    {
        return ["\145\155\141\151\154\137\x61\x74\x74\162\x69\x62\165\x74\145" => $this->email_attribute, "\x75\163\145\162\156\x61\x6d\145\x5f\141\x74\x74\162\x69\142\x75\164\145" => $this->username_attribute, "\143\x75\x73\x74\157\155\137\141\x74\x74\x72\x69\142\x75\164\145\x73" => $this->getCustomAttributes()];
    }
    public function getEmailAttribute() : string
    {
        return $this->email_attribute;
    }
    public function getUsernameAttribute() : string
    {
        return $this->username_attribute;
    }
    public function getCustomAttributes() : array
    {
        if (!empty($this->custom_attributes)) {
            goto L4;
        }
        $AW = \Drupal::service("\x75\165\x69\x64");
        $lB = $AW->generate();
        $this->custom_attributes = [$lB => ["\x69\144" => $lB, "\x6d\141\x63\150\151\156\145\x5f\156\x61\155\x65" => "\123\x65\154\x65\x63\x74", "\x61\x74\x74\162\151\x62\165\164\x65\x5f\x6e\x61\155\x65" => "\x53\x65\154\x65\x63\x74"]];
        L4:
        return $this->custom_attributes;
    }
}
final class RoleMapping
{
    public ?bool $enable_role_mapping = false;
    public ?bool $disable_role_update = false;
    public ?string $default_role = '';
    public ?string $role_attribute = '';
    public ?bool $role_based_restriction = false;
    public ?string $role_restriction_attrname = '';
    public ?string $typeof_role_restriction = '';
    public ?string $list_of_restricted_roles = '';
    public ?string $redirect_url_for_role_restriction = '';
    public ?array $custom_roles = [];
    public function setList(array $xS)
    {
        foreach ($xS as $T1 => $xj) {
            if (!($T1 === "\x63\x75\163\x74\157\155\137\162\157\154\x65\163")) {
                goto xD;
            }
            foreach ($xj as $oZ) {
                $yg[$oZ["\x69\x64"]] = $oZ;
                Qf:
            }
            CS:
            $xj = $yg ?? [];
            xD:
            $this->{$T1} = isset($xj) ? $xj : $this->{$T1};
            N5:
        }
        bE:
        return $this;
    }
    public function getList()
    {
        return ["\145\x6e\x61\x62\x6c\145\137\x72\157\154\145\x5f\x6d\x61\160\x70\x69\x6e\147" => $this->enable_role_mapping, "\144\x69\x73\141\x62\154\x65\137\162\157\x6c\x65\x5f\x75\160\144\141\x74\145" => $this->disable_role_update, "\162\157\154\145\137\x61\164\164\162\x69\x62\x75\x74\x65" => $this->role_attribute, "\144\145\x66\x61\165\154\x74\137\162\x6f\x6c\x65" => $this->default_role, "\143\165\163\x74\157\x6d\x5f\162\x6f\154\145\x73" => $this->getCustomRoles(), "\x72\157\154\145\137\x62\x61\x73\x65\144\137\162\x65\163\x74\162\x69\143\x74\x69\157\156" => $this->role_based_restriction, "\162\157\154\x65\137\162\x65\x73\x74\x72\151\143\164\151\x6f\156\137\141\x74\164\162\x6e\x61\155\x65" => $this->role_restriction_attrname, "\164\171\160\x65\157\x66\x5f\162\x6f\154\x65\x5f\162\145\x73\x74\x72\151\143\x74\x69\157\156" => $this->typeof_role_restriction, "\154\x69\x73\x74\x5f\x6f\146\x5f\x72\145\163\x74\162\x69\x63\x74\x65\x64\137\162\157\x6c\x65\163" => $this->list_of_restricted_roles, "\162\145\x64\x69\x72\x65\x63\x74\x5f\165\162\154\137\x66\x6f\162\137\162\157\154\x65\137\x72\145\163\164\162\151\x63\x74\x69\x6f\156" => $this->redirect_url_for_role_restriction];
    }
    public function isEnableRoleMapping() : bool
    {
        return $this->enable_role_mapping;
    }
    public function isDisableRoleUpdate() : bool
    {
        return $this->disable_role_update;
    }
    public function getDefaultRole() : string
    {
        return $this->default_role;
    }
    public function getRoleAttribute() : string
    {
        return $this->role_attribute;
    }
    public function isRoleBasedRestriction() : bool
    {
        return $this->role_based_restriction;
    }
    public function getRoleRestrictionAttrname() : string
    {
        return $this->role_restriction_attrname;
    }
    public function getTypeofRoleRestriction() : string
    {
        return $this->typeof_role_restriction;
    }
    public function getListOfRestrictedRoles() : string
    {
        return $this->list_of_restricted_roles;
    }
    public function getRedirectUrlForRoleRestriction() : string
    {
        return $this->redirect_url_for_role_restriction;
    }
    public function getCustomRoles() : array
    {
        if (!empty($this->custom_roles)) {
            goto Vk;
        }
        $AW = \Drupal::service("\x75\x75\x69\144");
        $lB = $AW->generate();
        $this->custom_roles = [$lB => ["\x69\144" => $lB, "\165\x73\x65\162\x5f\163\160\x5f\162\x6f\154\x65\x5f\156\x61\155\145" => "\x61\x75\x74\x68\x65\156\164\151\143\x61\x74\x65\x64", "\x75\x73\x65\162\x5f\x69\144\x70\137\x72\157\x6c\x65\x5f\x6e\x61\155\x65" => '']];
        Vk:
        return $this->custom_roles;
    }
}
final class ProfileMapping
{
    public ?bool $enable_profile_mapping = false;
    public ?string $profile_entity_type = '';
    public ?array $profile_map = [];
    public function setList(array $xS)
    {
        foreach ($xS as $T1 => $xj) {
            if (!($T1 === "\x70\x72\157\146\x69\x6c\x65\137\x6d\141\160")) {
                goto Pn;
            }
            foreach ($xj as $aF) {
                $yg[$aF["\151\x64"]] = $aF;
                gl:
            }
            O7:
            $xj = $yg ?? [];
            Pn:
            $this->{$T1} = isset($xj) ? $xj : $this->{$T1};
            mX:
        }
        hG:
        return $this;
    }
    public function getList()
    {
        return ["\x65\x6e\x61\x62\x6c\x65\137\x70\162\157\146\x69\154\145\x5f\x6d\141\x70\x70\151\156\147" => $this->enable_profile_mapping ?? null, "\x70\x72\x6f\146\151\x6c\145\137\145\156\164\151\164\171\x5f\x74\x79\160\x65" => $this->profile_entity_type ?? null, "\x70\x72\157\146\151\x6c\145\x5f\155\x61\160" => $this->getProfileMap()];
    }
    public function isEnableProfileMapping() : bool
    {
        return $this->enable_profile_mapping;
    }
    public function getProfileEntityType() : string
    {
        return $this->profile_entity_type;
    }
    public function getProfileMap() : array
    {
        if (!empty($this->profile_map)) {
            goto Dl;
        }
        $AW = \Drupal::service("\x75\x75\x69\x64");
        $lB = $AW->generate();
        $this->profile_map = [$lB => ["\151\144" => $lB, "\165\163\145\x72\x5f\160\x72\x6f\x66\x69\154\145\137\146\151\145\154\144\137\x6e\x61\155\x65" => "\x73\145\154\145\x63\164\145\144", "\165\x73\x65\162\137\160\x72\x6f\x66\x69\154\145\137\x69\x64\x70\x5f\141\x74\164\x72\151\x62\165\164\145\x5f\156\x61\155\145" => '']];
        Dl:
        return $this->profile_map;
    }
}
final class GroupMapping
{
    public ?bool $enable_group_mapping = false;
    public ?bool $keep_existing_groups = false;
    public ?string $group_attribute = '';
    public ?array $group_map = [];
    public function setList(array $xS)
    {
        foreach ($xS as $T1 => $xj) {
            if (!($T1 === "\x67\x72\x6f\165\160\137\155\x61\x70")) {
                goto yT;
            }
            foreach ($xj as $fR) {
                $yg[$fR["\151\144"]] = $fR;
                sI:
            }
            Es:
            $xj = $yg ?? [];
            yT:
            $this->{$T1} = isset($xj) ? $xj : $this->{$T1};
            Zn:
        }
        rC:
        return $this;
    }
    public function getList()
    {
        return ["\x67\162\157\x75\160\137\141\x74\x74\x72\151\142\x75\x74\x65" => $this->group_attribute, "\x67\162\157\x75\160\137\155\x61\160" => $this->getGroupMap(), "\x6b\x65\x65\160\137\145\x78\151\163\x74\x69\156\x67\137\x67\162\x6f\165\160\163" => $this->keep_existing_groups, "\145\156\x61\142\154\145\137\147\162\157\165\x70\x5f\x6d\x61\160\x70\151\x6e\x67" => $this->enable_group_mapping];
    }
    public function isEnableGroupMapping() : bool
    {
        return $this->enable_group_mapping;
    }
    public function isKeepExistingGroups() : bool
    {
        return $this->keep_existing_groups;
    }
    public function getGroupAttribute() : string
    {
        return $this->group_attribute;
    }
    public function getGroupMap() : array
    {
        if (!empty($this->group_map)) {
            goto AE;
        }
        $AW = \Drupal::service("\165\165\x69\x64");
        $lB = $AW->generate();
        $this->group_map = [$lB => ["\x69\144" => $lB, "\147\162\x6f\165\x70\x5f\x6e\x61\155\x65" => '', "\157\141\165\x74\x68\x5f\163\x65\x72\x76\145\x72\x5f\141\164\x74\162\163" => '']];
        AE:
        return $this->group_map;
    }
}
