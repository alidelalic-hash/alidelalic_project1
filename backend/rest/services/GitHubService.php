<?php

require_once dirname(__DIR__, 2) . '/config/config.php';

class GitHubNotFoundException extends InvalidArgumentException {}

class GitHubService
{
    private const API_URL = 'https://api.github.com';

    public function getProfile($username)
    {
        $profile = $this->apiRequest('/users/' . rawurlencode($this->validateUsername($username)));
        return [
            'login' => (string) ($profile['login'] ?? ''),
            'name' => (string) ($profile['name'] ?? ''),
            'avatar_url' => (string) ($profile['avatar_url'] ?? ''),
            'bio' => (string) ($profile['bio'] ?? ''),
            'location' => (string) ($profile['location'] ?? ''),
            'blog' => (string) ($profile['blog'] ?? ''),
            'html_url' => (string) ($profile['html_url'] ?? ''),
            'public_repos' => (int) ($profile['public_repos'] ?? 0),
            'followers' => (int) ($profile['followers'] ?? 0),
            'following' => (int) ($profile['following'] ?? 0),
        ];
    }

    public function getRepositories($username)
    {
        $repositories = $this->apiRequest(
            '/users/' . rawurlencode($this->validateUsername($username))
            . '/repos?sort=updated&per_page=100&type=owner'
        );
        $result = [];
        foreach ($repositories as $repository) {
            if (!is_array($repository)) {
                continue;
            }
            $result[] = [
                'name' => (string) ($repository['name'] ?? ''),
                'description' => (string) ($repository['description'] ?? ''),
                'language' => (string) ($repository['language'] ?? ''),
                'html_url' => (string) ($repository['html_url'] ?? ''),
                'homepage' => (string) ($repository['homepage'] ?? ''),
                'stars' => (int) ($repository['stargazers_count'] ?? 0),
                'forks' => (int) ($repository['forks_count'] ?? 0),
                'updated_at' => (string) ($repository['updated_at'] ?? ''),
            ];
        }
        return $result;
    }

    public function getAuthorizationUrl()
    {
        $clientId = Config::GITHUB_CLIENT_ID();
        $redirectUri = Config::GITHUB_REDIRECT_URI();
        if ($clientId === '' || $redirectUri === '') {
            throw new RuntimeException('GitHub OAuth is not configured.');
        }
        $state = bin2hex(random_bytes(24));
        $_SESSION['github_oauth_state'] = $state;
        return 'https://github.com/login/oauth/authorize?' . http_build_query([
            'client_id' => $clientId,
            'redirect_uri' => $redirectUri,
            'scope' => 'read:user user:email',
            'state' => $state,
        ], '', '&', PHP_QUERY_RFC3986);
    }

    public function exchangeCode($code)
    {
        $clientId = Config::GITHUB_CLIENT_ID();
        $clientSecret = Config::GITHUB_CLIENT_SECRET();
        $redirectUri = Config::GITHUB_REDIRECT_URI();
        if ($clientId === '' || $clientSecret === '' || $redirectUri === '') {
            throw new RuntimeException('GitHub OAuth is not configured.');
        }

        $response = $this->request('https://github.com/login/oauth/access_token', [
            'client_id' => $clientId,
            'client_secret' => $clientSecret,
            'code' => $code,
            'redirect_uri' => $redirectUri,
        ], ['Accept: application/json']);
        $accessToken = (string) ($response['access_token'] ?? '');
        if ($accessToken === '') {
            throw new RuntimeException('GitHub OAuth did not return an access token.');
        }

        $profile = $this->request('https://api.github.com/user', null, [
            'Accept: application/vnd.github+json',
            'Authorization: Bearer ' . $accessToken,
        ], 'GET');
        $emails = $this->request('https://api.github.com/user/emails', null, [
            'Accept: application/vnd.github+json',
            'Authorization: Bearer ' . $accessToken,
        ], 'GET');

        $email = '';
        foreach ($emails as $emailRecord) {
            if (is_array($emailRecord)
                && ($emailRecord['primary'] ?? false)
                && ($emailRecord['verified'] ?? false)
            ) {
                $email = (string) ($emailRecord['email'] ?? '');
                break;
            }
        }
        $profile['email'] = $email;
        return $profile;
    }

    private function validateUsername($username)
    {
        $username = trim((string) $username);
        if (!preg_match('/\A[A-Za-z0-9](?:[A-Za-z0-9-]{0,37}[A-Za-z0-9])?\z/', $username)) {
            throw new InvalidArgumentException('Enter a valid GitHub username.');
        }
        return $username;
    }

    private function apiRequest($path)
    {
        return $this->request(self::API_URL . $path, null, [
            'Accept: application/vnd.github+json',
        ], 'GET');
    }

    private function request($url, $postFields = null, array $headers = [], $method = 'POST')
    {
        if (!function_exists('curl_init')) {
            throw new RuntimeException('The PHP cURL extension is required for GitHub requests.');
        }
        $curl = curl_init($url);
        $options = [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_TIMEOUT => 12,
            CURLOPT_HTTPHEADER => array_merge($headers, ['User-Agent: CVer']),
        ];
        if ($method === 'POST') {
            $options[CURLOPT_POST] = true;
            $options[CURLOPT_POSTFIELDS] = $postFields === null ? '' : http_build_query($postFields);
        }
        curl_setopt_array($curl, $options);
        $body = curl_exec($curl);
        $status = (int) curl_getinfo($curl, CURLINFO_HTTP_CODE);
        $errno = curl_errno($curl);
        curl_close($curl);

        if ($body === false) {
            throw new RuntimeException($errno === CURLE_OPERATION_TIMEDOUT
                ? 'GitHub request timed out.'
                : 'GitHub request failed.', 502);
        }
        if ($status === 404) {
            throw new GitHubNotFoundException('GitHub profile not found.');
        }
        if ($status === 429) {
            throw new RuntimeException('GitHub API rate limit exceeded.', 429);
        }
        if ($status < 200 || $status >= 300) {
            throw new RuntimeException('GitHub API returned HTTP ' . $status . '.', $status >= 500 ? 502 : $status);
        }

        $data = json_decode($body, true);
        if (json_last_error() !== JSON_ERROR_NONE || !is_array($data)) {
            throw new RuntimeException('GitHub returned an invalid response.');
        }
        return $data;
    }
}
