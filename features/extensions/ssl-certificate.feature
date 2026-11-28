Feature:
  In order to run my application with HTTPS locally
  As a user
  I want Companienv to generate a self-signed SSL certificate if it does not exist yet

  Scenario: It generates the certificate for the default domain of the .env.dist
    Given the file ".env.dist" contains:
    """
    ## SSL
    #+ssl-certificate(SSL_PRIVATE_KEY_PATH SSL_CERTIFICATE_PATH SSL_DOMAIN_NAME)
    SSL_PRIVATE_KEY_PATH=.build/companienv-behat-server.key
    SSL_CERTIFICATE_PATH=.build/companienv-behat-server.crt
    SSL_DOMAIN_NAME=example.ddev.site
    """
    And the file ".build/companienv-behat-server.key" does not exist
    And the file ".build/companienv-behat-server.crt" does not exist
    When I run the companion with the following answers:
      | Let's fix this? (y)                                                                                                  | y                 |
      | Variables SSL_PRIVATE_KEY_PATH and SSL_CERTIFICATE_PATH and SSL_DOMAIN_NAME represents an SSL certificate. Do you want to automatically generate them? (y) | y |
      | Enter the domain name for which to generate the self-signed SSL certificate: (example.ddev.site)                     | example.ddev.site |
      | Write these values to .env? (y) | y |
    Then the file ".env" should contain:
    """
    SSL_PRIVATE_KEY_PATH=.build/companienv-behat-server.key
    SSL_CERTIFICATE_PATH=.build/companienv-behat-server.crt
    SSL_DOMAIN_NAME=example.ddev.site
    """
    And the file ".build/companienv-behat-server.key" should exist
    And the file ".build/companienv-behat-server.crt" should exist
