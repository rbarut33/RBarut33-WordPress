<?php
/**
 * RBarut33 MCP OAuth 2.1 authorization-code + PKCE (S256).
 * OAuth discovery, dynamic client registration, consent, and short-lived bearer tokens.
 */
if (!defined('ABSPATH')) { exit; }

function rbarut33_oauth_issuer() { return untrailingslashit(home_url('/')); }
function rbarut33_oauth_resource() { return untrailingslashit(rest_url('rbarut33/v1/mcp')); }
function rbarut33_oauth_auth_url() { return rest_url('rbarut33/v1/oauth/authorize'); }
function rbarut33_oauth_token_url() { return rest_url('rbarut33/v1/oauth/token'); }
function rbarut33_oauth_register_url() { return rest_url('rbarut33/v1/oauth/register'); }
function rbarut33_oauth_b64url($value) { return rtrim(strtr(base64_encode($value), '+/', '-_'), '='); }

function rbarut33_oauth_authenticate_token($token) {
    if (!is_string($token) || $token === '') return false;
    $data = get_transient('rb33_mcp_at_' . hash('sha256', $token));
    if (!is_array($data) || empty($data['expires']) || (int)$data['expires'] < time()) return false;
    if (!hash_equals(rbarut33_oauth_resource(), (string)($data['resource'] ?? ''))) return false;
    return $data;
}

function rbarut33_oauth_json($data, $status = 200) {
    $response = new WP_REST_Response($data, $status);
    $response->header('Cache-Control', 'no-store');
    $response->header('Pragma', 'no-cache');
    return $response;
}
function rbarut33_oauth_register(WP_REST_Request $request) {
    $data = $request->get_json_params();
    if (!is_array($data)) $data = array();
    $redirects = array_values(array_filter(array_map('esc_url_raw', (array)($data['redirect_uris'] ?? array()))));
    if (!$redirects || empty($data['client_name'])) return rbarut33_oauth_json(array('error'=>'invalid_client_metadata','error_description'=>'client_name ve redirect_uris zorunludur.'), 400);
    foreach ($redirects as $uri) {
        $scheme = strtolower((string)wp_parse_url($uri, PHP_URL_SCHEME));
        $host = strtolower((string)wp_parse_url($uri, PHP_URL_HOST));
        $local = in_array($host, array('localhost','127.0.0.1','::1'), true);
        if (!$host || ($scheme !== 'https' && !($scheme === 'http' && $local))) return rbarut33_oauth_json(array('error'=>'invalid_redirect_uri','error_description'=>'Yönlendirme adresi HTTPS olmalı; yalnızca yerel geliştirme adreslerinde HTTP kabul edilir.'), 400);
    }
    $client_id = 'rb33_' . wp_generate_password(40, false, false);
    $client = array(
        'client_id'=>$client_id, 'client_name'=>sanitize_text_field($data['client_name']),
        'redirect_uris'=>$redirects, 'grant_types'=>array('authorization_code'),
        'response_types'=>array('code'), 'token_endpoint_auth_method'=>'none',
        'scope'=>implode(' ', array_keys(rbarut33_mcp_permission_catalog()))
    );
    set_transient('rb33_mcp_client_' . hash('sha256',$client_id), $client, YEAR_IN_SECONDS);
    return rbarut33_oauth_json($client, 201);
}
function rbarut33_oauth_authorize(WP_REST_Request $request) {
    $p = $request->get_params();
    $client_id = sanitize_text_field($p['client_id'] ?? '');
    $redirect_uri = esc_url_raw($p['redirect_uri'] ?? '');
    $state = sanitize_text_field($p['state'] ?? '');
    $challenge = sanitize_text_field($p['code_challenge'] ?? '');
    $method = sanitize_key($p['code_challenge_method'] ?? '');
    $scope = preg_split('/\s+/', trim((string)($p['scope'] ?? 'site.read content.read')));
    $resource = untrailingslashit(esc_url_raw($p['resource'] ?? rbarut33_oauth_resource()));
    $client = get_transient('rb33_mcp_client_' . hash('sha256',$client_id));
    if (!is_array($client) || !in_array($redirect_uri, $client['redirect_uris'], true) || $method !== 'S256' || !preg_match('/^[A-Za-z0-9_-]{43,128}$/', $challenge) || $resource !== rbarut33_oauth_resource()) {
        return rbarut33_oauth_json(array('error'=>'invalid_request','error_description'=>'OAuth istemcisi, yönlendirme adresi, PKCE veya resource bilgisi geçersiz.'), 400);
    }
    $allowed = array_keys(rbarut33_mcp_permission_catalog());
    $enabled_scopes = rbarut33_mcp_permissions_array(rbarut33_system_settings()['mcp_permissions']);
    $scope = array_values(array_intersect($allowed, $enabled_scopes, array_filter($scope)));
    if (!$scope) $scope = array('site.read','content.read');
    if (!is_user_logged_in()) {
        $current = add_query_arg($p, rbarut33_oauth_auth_url());
        wp_safe_redirect(wp_login_url($current)); exit;
    }
    if (!current_user_can('manage_options')) return rbarut33_oauth_json(array('error'=>'access_denied','error_description'=>'Bu MCP sunucusuna yalnızca site yöneticisi onay verebilir.'),403);
    $nonce = wp_create_nonce('rb33_oauth_consent_' . $client_id);
    if (strtoupper($request->get_method()) === 'POST') {
        $posted_nonce = sanitize_text_field($request->get_param('_wpnonce') ?? '');
        if (!wp_verify_nonce($posted_nonce, 'rb33_oauth_consent_' . $client_id)) return rbarut33_oauth_json(array('error'=>'invalid_request','error_description'=>'Onay anahtarı geçersiz.'),403);
        if ($request->get_param('decision') !== 'approve') {
            wp_redirect(add_query_arg(array('error'=>'access_denied','state'=>$state),$redirect_uri), 302, 'RBarut33 MCP OAuth'); exit;
        }
        $code = wp_generate_password(48, false, false);
        set_transient('rb33_mcp_code_' . hash('sha256',$code), array(
            'client_id'=>$client_id, 'redirect_uri'=>$redirect_uri, 'challenge'=>$challenge,
            'scopes'=>$scope, 'resource'=>$resource, 'user_id'=>get_current_user_id(), 'expires'=>time()+300
        ), 5 * MINUTE_IN_SECONDS);
        wp_redirect(add_query_arg(array('code'=>$code,'state'=>$state),$redirect_uri), 302, 'RBarut33 MCP OAuth'); exit;
    }
    $labels = rbarut33_mcp_permission_catalog();
    $list = '';
    foreach ($scope as $item) $list .= '<li>' . esc_html($labels[$item] ?? $item) . '</li>';
    $html = '<!doctype html><html lang="tr"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>MCP erişim onayı</title><style>body{font:16px Arial;background:#faf3e0;color:#33251f;padding:24px}.card{max-width:540px;margin:8vh auto;background:white;padding:28px;border-top:7px solid #800020}h1{color:#800020}button{padding:12px 20px;background:#800020;color:white;border:0;margin:8px 8px 0 0;cursor:pointer}.deny{background:#666}</style><main class="card"><h1>RBarut33 MCP erişim izni</h1><p><b>' . esc_html($client['client_name']) . '</b> uygulaması aşağıdaki yetkileri istiyor:</p><ul>' . $list . '</ul><form method="post">' . wp_nonce_field('rb33_oauth_consent_' . $client_id, '_wpnonce', true, false);
    foreach (array('client_id','redirect_uri','state','code_challenge','code_challenge_method','scope','resource') as $key) $html .= '<input type="hidden" name="' . esc_attr($key) . '" value="' . esc_attr(is_array($p[$key] ?? null) ? implode(' ', $p[$key]) : (string)($p[$key] ?? '')) . '">';
    $html .= '<button name="decision" value="approve">İzin ver ve bağlan</button><button class="deny" name="decision" value="deny">Reddet</button></form></main></html>';
    return new WP_REST_Response($html, 200, array('Content-Type'=>'text/html; charset=utf-8','Cache-Control'=>'no-store'));
}
function rbarut33_oauth_token(WP_REST_Request $request) {
    $p = $request->get_body_params();
    if (!$p) $p = $request->get_json_params();
    if (!is_array($p)) $p = array();
    if (($p['grant_type'] ?? '') !== 'authorization_code') return rbarut33_oauth_json(array('error'=>'unsupported_grant_type'),400);
    $code = (string)($p['code'] ?? '');
    $key = 'rb33_mcp_code_' . hash('sha256',$code);
    $record = get_transient($key);
    if (!is_array($record)) return rbarut33_oauth_json(array('error'=>'invalid_grant'),400);
    delete_transient($key);
    $client_id = (string)($p['client_id'] ?? '');
    $verifier = (string)($p['code_verifier'] ?? '');
    $redirect = esc_url_raw($p['redirect_uri'] ?? '');
    $resource = untrailingslashit(esc_url_raw($p['resource'] ?? $record['resource']));
    $challenge = rbarut33_oauth_b64url(hash('sha256',$verifier,true));
    if ($client_id !== $record['client_id'] || $redirect !== $record['redirect_uri'] || $resource !== $record['resource'] || !hash_equals($record['challenge'],$challenge) || (int)$record['expires'] < time()) {
        return rbarut33_oauth_json(array('error'=>'invalid_grant','error_description'=>'Kod, PKCE doğrulaması veya resource eşleşmedi.'),400);
    }
    $access = wp_generate_password(64, false, false);
    $expires = time() + HOUR_IN_SECONDS;
    set_transient('rb33_mcp_at_' . hash('sha256',$access), array(
        'scopes'=>$record['scopes'], 'user_id'=>$record['user_id'],
        'resource'=>$record['resource'], 'expires'=>$expires
    ), HOUR_IN_SECONDS);
    return rbarut33_oauth_json(array('access_token'=>$access,'token_type'=>'Bearer','expires_in'=>HOUR_IN_SECONDS,'scope'=>implode(' ',$record['scopes'])));
}

add_action('rest_api_init', function () {
    register_rest_route('rbarut33/v1','/oauth/register',array('methods'=>'POST','callback'=>'rbarut33_oauth_register','permission_callback'=>'__return_true'));
    register_rest_route('rbarut33/v1','/oauth/authorize',array(
        array('methods'=>'GET','callback'=>'rbarut33_oauth_authorize','permission_callback'=>'__return_true'),
        array('methods'=>'POST','callback'=>'rbarut33_oauth_authorize','permission_callback'=>'__return_true')
    ));
    register_rest_route('rbarut33/v1','/oauth/token',array('methods'=>'POST','callback'=>'rbarut33_oauth_token','permission_callback'=>'__return_true'));
});

add_action('parse_request', function () {
    $path = (string) wp_parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
    $path = '/' . trim($path, '/');
    $issuer = rbarut33_oauth_issuer();
    if ($path === '/.well-known/oauth-protected-resource') {
        $data = array('resource'=>rbarut33_oauth_resource(),'authorization_servers'=>array($issuer),'scopes_supported'=>array_keys(rbarut33_mcp_permission_catalog()),'bearer_methods_supported'=>array('header'));
    } elseif ($path === '/.well-known/oauth-authorization-server') {
        $data = array('issuer'=>$issuer,'authorization_endpoint'=>rbarut33_oauth_auth_url(),'token_endpoint'=>rbarut33_oauth_token_url(),'registration_endpoint'=>rbarut33_oauth_register_url(),'response_types_supported'=>array('code'),'grant_types_supported'=>array('authorization_code'),'code_challenge_methods_supported'=>array('S256'),'token_endpoint_auth_methods_supported'=>array('none'),'scopes_supported'=>array_keys(rbarut33_mcp_permission_catalog()));
    } else { return; }
    status_header(200); nocache_headers(); header('Content-Type: application/json; charset=utf-8');
    echo wp_json_encode($data, JSON_UNESCAPED_SLASHES|JSON_UNESCAPED_UNICODE); exit;
}, 0);
