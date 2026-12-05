<div align="center">

<img src="https://raw.githubusercontent.com/barthjs/fin-tracker/refs/heads/main/resources/images/logo/logo.svg" height="200px" alt="Fin-Tracker logo">

<h1>Household Finance Manager</h1>

<p>
  <a href="https://github.com/barthjs/fin-tracker/releases">
    <img src="https://img.shields.io/github/v/release/barthjs/fin-tracker?sort=semver&label=version" alt="GitHub Release">
  </a>
  <a href="https://github.com/barthjs/fin-tracker/blob/main/LICENSE">
    <img src="https://img.shields.io/github/license/barthjs/fin-tracker" alt="License">
  </a>
</p>

<img src="resources/screenshots/dashboard.png" alt="Fin-Tracker Dashboard">

</div>

<hr>

<a id="readme-top"></a>

<details>
  <summary>Table of Contents</summary>
  <ol>
    <li><a href="#about">About</a></li>
    <li>
      <a href="#getting-started">Getting Started</a>
      <ul>
        <li><a href="#prerequisites">Prerequisites</a></li>
        <li><a href="#installation">Installation</a></li>
      </ul>
    </li>
    <li><a href="#configuration">Configuration</a></li>
    <li><a href="#openid-connect-sso">OpenID Connect (SSO)</a></li>
    <li><a href="#account-management">Account Management</a></li>
    <li><a href="#screenshots">Screenshots</a></li>
    <li><a href="#updating">Updating</a></li>
    <li><a href="#backup">Backup</a></li>
    <li><a href="#contributing">Contributing</a></li>
    <li><a href="#development">Development</a></li>
    <li><a href="#api-reference">API Reference</a></li>
    <li><a href="#built-with">Built With</a></li>
    <li><a href="#license">License</a></li>
  </ol>
</details>

## About

**Fin-Tracker** is a self-hostable, web-based household finance manager designed to help you monitor and organize your
finances across multiple bank accounts and investment portfolios.

### Features

- Track and visualize expenses and revenues from multiple bank accounts
- Record and manage trades across multiple investment portfolios
- Import and export data via CSV and Excel
- Multi-user support
- Single Sign-On via OpenID Connect
- Fully containerized and ready for self-hosting with Docker

## Getting Started

### Prerequisites

- [Docker](https://docs.docker.com/engine/install/)
- [Docker Compose](https://docs.docker.com/compose/install/)

Fin-Tracker supports PostgreSQL only. The [compose.yaml](compose.yaml) includes a PostgreSQL container.

### Installation

1. Create an app directory:

    ```shell
    mkdir -p /opt/fin-tracker
    cd /opt/fin-tracker
    ```

2. Create a `.env` file using the values from the [.env.example](.env.example) and adjust it as needed.

    ```shell
    curl https://raw.githubusercontent.com/barthjs/fin-tracker/main/.env.example -o .env
    ```

3. Download the [compose.yaml](compose.yaml) file.

    ```shell
    curl https://raw.githubusercontent.com/barthjs/fin-tracker/main/compose.yaml -o compose.yaml
    ```

4. Start the application:

    ```shell
    docker compose up -d
    ```

5. Log in at [http://localhost:8080](http://localhost:8080) using the default credentials:

    - **Username**: `admin`
    - **Password**: `admin`

Upon the first login, you will be redirected to the profile page to change the default password.

## Configuration

The [.env.example](.env.example) contains all supported settings with their production defaults.
Adjust them in the `.env` file:

| Environment variable     | Default                 | Description                                                                                          |
|--------------------------|-------------------------|------------------------------------------------------------------------------------------------------|
| `APP_NAME`               | `Fin-Tracker`           | Application name shown in the interface and used as email sender name                                |
| `APP_KEY`                | (required)              | Key used to encrypt and decrypt data. Generate with: `echo -n 'base64:'; openssl rand -base64 32`    |
| `APP_DEBUG`              | `false`                 | Show detailed error pages. Enable only temporarily for troubleshooting.                              |
| `APP_URL`                | `http://localhost:8080` | Base URL of the application                                                                          |
| `APP_ALLOW_REGISTRATION` | `false`                 | Enable/disable user self-registration                                                                |
| `APP_DEFAULT_CURRENCY`   | `EUR`                   | Currency to use when creating new users (ISO 4217)                                                   |
| `APP_WEBHOOK_SECRET`     | (optional)              | Secret to sign notifications to the webhook channel                                                  |
| `LOG_CHANNEL`            | `stdout`                | `stdout` logs to Docker, `file` writes one file per day to `/app/storage/app/logs` and keeps 14 days |
| `LOG_LEVEL`              | `warning`               | Log level: `debug`, `info`, `warning`, `error`                                                       |
| `DB_CONNECTION`          | `pgsql`                 | Database driver, only `pgsql` is supported                                                           |
| `DB_HOST`                | `database`              | Database host name (service or container name in Docker Compose)                                     |
| `DB_PORT`                | `5432`                  | Database port                                                                                        |
| `DB_DATABASE`            | `fin-tracker`           | Database name                                                                                        |
| `DB_USERNAME`            | `postgres`              | Database username                                                                                    |
| `DB_PASSWORD`            | (required)              | Database password                                                                                    |
| `MAIL_MAILER`            | `log`                   | Mail driver: `smtp` sends emails, `log` writes them to the log                                       |
| `MAIL_SCHEME`            | (empty)                 | `smtps` for TLS, `smtp` for STARTTLS. If empty, port `465` uses `smtps` and any other port `smtp`    |
| `MAIL_HOST`              | (empty)                 | Mail server host, required for `smtp`                                                                |
| `MAIL_PORT`              | (empty)                 | Mail server port, required for `smtp`                                                                |
| `MAIL_USERNAME`          | (empty)                 | Mail server username                                                                                 |
| `MAIL_PASSWORD`          | (empty)                 | Mail server password                                                                                 |
| `MAIL_FROM_ADDRESS`      | (empty)                 | Sender email address, required for `smtp`                                                            |
| `MAIL_FROM_NAME`         | `APP_NAME`              | Sender name                                                                                          |
| `SESSION_LIFETIME`       | `43800`                 | Minutes of inactivity until a user is logged out                                                     |
| `PUID`                   | `1000`                  | User id of the user running the app                                                                  |
| `PGID`                   | `1000`                  | Group id of the user running the app                                                                 |

## OpenID Connect (SSO)

Fin-Tracker supports authentication via OpenID Connect (OIDC). You can configure a generic provider or use
pre-configured integrations for common identity providers.

### Generic Provider

To use a generic OIDC provider, set the following variables in your `.env`. The provider must support OIDC Discovery via
the provided base URL.

```dotenv
OIDC_ENABLED=true
OIDC_URL=https://auth.example.com
OIDC_CLIENT_ID=your-client-id
OIDC_CLIENT_SECRET=your-client-secret
```

### Specialized Providers

Fin-Tracker includes built-in support for the following identity providers. These follow a consistent environment
variable pattern:

```dotenv
PREFIX_OIDC_ENABLED=true
PREFIX_OIDC_URL=https://auth.example.com
PREFIX_OIDC_CLIENT_ID=your-client-id
PREFIX_OIDC_CLIENT_SECRET=your-client-secret
```

- [Authelia](https://www.authelia.com/configuration/identity-providers/openid-connect/clients/): Use prefix `AUTHELIA`
- [Authentik](https://docs.goauthentik.io/add-secure-apps/providers/oauth2/): Use prefix `AUTHENTIK`
- [Gitea](https://docs.gitea.com/development/oauth2-provider): Use prefix `GITEA`
- [Keycloak](https://www.keycloak.org/documentation): Use prefix `KEYCLOAK` (see specific configuration below)

#### Keycloak Configuration

Keycloak requires a realm name in addition to the base URL:

```dotenv
KEYCLOAK_OIDC_ENABLED=true
KEYCLOAK_OIDC_URL=https://auth.example.com
KEYCLOAK_OIDC_REALM=master
KEYCLOAK_OIDC_CLIENT_ID=your-client-id
KEYCLOAK_OIDC_CLIENT_SECRET=your-client-secret
```

### Redirect URI

When configuring your Identity Provider (IdP), you must use the following callback URL:

`https://your-domain.com/auth/oidc/[provider]/callback`

Replace `[provider]` with the identifier of your provider (`authelia`, `authentik`, `gitea`, `keycloak`, or `oidc` for
the generic provider).

## Account Management

If you lose access to your account, you can reset your password or disable 2FA via the command line.

### Reset Password

To reset a user's password:

```shell
docker compose exec fin-tracker php artisan reset-password
```

### Disable 2FA

To disable two-factor authentication for a user:

```shell
docker compose exec fin-tracker php artisan disable-2fa
```

## Screenshots

![](resources/screenshots/transactions.png)

<p align="right">(<a href="#readme-top">back to top</a>)</p>  

![](resources/screenshots/statistics.png)

<p align="right">(<a href="#readme-top">back to top</a>)</p>  

![](resources/screenshots/accounts.png)

<p align="right">(<a href="#readme-top">back to top</a>)</p>

## Updating

Before updating to a new major version, it is recommended to export your data using the CSV export feature.

Always check the changelog for any breaking changes or new configuration options.

```shell
cd /opt/fin-tracker
docker compose pull && docker compose up -d
```

## Backup

Back up all Docker volumes used in the [compose.yaml](compose.yaml) as well as the `.env`.

## Contributing

Contributions are welcome. If you encounter a bug, have a feature request, or need support, feel free
to [open an issue](https://github.com/barthjs/fin-tracker/issues/).

Please read the [contributing guidelines](CONTRIBUTING.md) for more details.

## Development

See the [CONTRIBUTING.md](CONTRIBUTING.md) for details on how to set up a development environment.

## API Reference

Fin-Tracker includes a RESTful API under `/api/v1`. The API is documented using the OpenAPI standard
and is accessible directly within your installation:

- **Interactive Documentation**: `https://your-domain.com/docs/api`
- **OpenAPI Specification**: `https://your-domain.com/docs/api.json`

## Built With

- <a href="https://php.net" target="_blank">
    <img src="https://img.shields.io/badge/PHP-8.5-777BB4?style=flat-square&logo=php" alt="PHP 8.5">
  </a>
- <a href="https://laravel.com" target="_blank">
    <img src="https://img.shields.io/badge/Laravel-13-FF2D20?style=flat-square&logo=laravel" alt="Laravel 13">
  </a>
- <a href="https://filamentphp.com/" target="_blank">
    <img src="https://img.shields.io/badge/Filament-5-E9B228?style=flat-square" alt="Filament 5">
  </a>
- <a href="https://tabler.io/icons" target="_blank">
    <img src="https://img.shields.io/badge/Tabler_Icons-grey?style=flat-square" alt="Tabler Icons">
  </a>

## License

Distributed under the MIT License. See [LICENSE](LICENSE) for more information.

<p align="right">(<a href="#readme-top">back to top</a>)</p>
