<?php

// PHPMailer - PHP email creation and transport class.
// PHP Version 5.5.
// @see       https://github.com/PHPMailer/PHPMailer/ The PHPMailer GitHub project
// @author    Marcus Bointon (Synchro/coolbru) <phpmailer@synchromedia.co.uk>
// @author    Jim Jagielski (jimjag) <jimjag@gmail.com>
// @author    Andy Prevost (codeworxtech) <codeworxtech@users.sourceforge.net>
// @author    Brent R. Matzelle (original founder)
// @copyright 2012 - 2020 Marcus Bointon
// @copyright 2010 - 2012 Jim Jagielski
// @copyright 2004 - 2009 Andy Prevost
// @license   https://www.gnu.org/licenses/old-licenses/lgpl-2.1.html GNU Lesser General Public License
// @note      This program is distributed in the hope that it will be useful - WITHOUT
// ANY WARRANTY; without even the implied warranty of MERCHANTABILITY or
// FITNESS FOR A PARTICULAR PURPOSE.

namespace lib\mail\PHPMailer;

use League\OAuth2\Client\Grant\RefreshToken;
use League\OAuth2\Client\Provider\AbstractProvider;
use League\OAuth2\Client\Token\AccessToken;

// OAuth - OAuth2 authentication
class OAuth implements OAuthTokenProvider
{
        // An instance of the League
    protected $provider;

        // The current OAuth access
    protected $oauthToken;

        // The user's email address
    protected $oauthUserEmail = '';

        // The client secret, generated
    protected $oauthClientSecret = '';

        // The client ID, generated
    protected $oauthClientId = '';

        // The refresh token, used
    protected $oauthRefreshToken = '';

        // OAuth constructor
    public function __construct($options)
    {
        $this->provider = $options['provider'];
        $this->oauthUserEmail = $options['userName'];
        $this->oauthClientSecret = $options['clientSecret'];
        $this->oauthClientId = $options['clientId'];
        $this->oauthRefreshToken = $options['refreshToken'];
    }

        // Get a new RefreshToken
    protected function getGrant()
    {
        return new RefreshToken();
    }

        // Get a new AccessToken
    protected function getToken()
    {
        return $this->provider->getAccessToken(
            $this->getGrant(),
            ['refresh_token' => $this->oauthRefreshToken]
        );
    }

        // Generate a base64-encoded
    public function getOauth64()
    {
        //Get a new token if it's not available or has expired
        if (null === $this->oauthToken || $this->oauthToken->hasExpired()) {
            $this->oauthToken = $this->getToken();
        }

        return base64_encode(
            'user=' .
            $this->oauthUserEmail .
            "\001auth=Bearer " .
            $this->oauthToken .
            "\001\001"
        );
    }
}
