Feature:
  In order to keep passwords and other secrets out of my terminal
  As a user
  I want variables marked with "secret" to be asked without echoing them or their current value

  Scenario: It asks a secret twice and stores it safely quoted
    Given the file ".env.dist" contains:
    """
    ## Database
    #+secret(DB_PASSWORD)
    DB_PASSWORD=
    """
    When I run the companion with the following answers:
      | Let's fix this? (y)     | y                        |
      | DB_PASSWORD ?           | A*fv5~KB4m#2Z$_!2iTpn]Wm |
      | DB_PASSWORD (repeat) ?  | A*fv5~KB4m#2Z$_!2iTpn]Wm |
      | Write these values to .env? (y) | y |
    Then the file ".env" should contain:
    """
    DB_PASSWORD='A*fv5~KB4m#2Z$_!2iTpn]Wm'
    """

  Scenario: It shows the public default of the .env.dist and keeps it if nothing is entered
    Given the file ".env.dist" contains:
    """
    ## Database
    #+secret(DB_PASSWORD)
    DB_USER=root
    DB_PASSWORD=changeme
    """
    When I run the companion with the following answers:
      | Let's fix this? (y)      | y    |
      | DB_USER ? (root)         | root |
      | DB_PASSWORD ? (changeme) |      |
      | Write these values to .env? (y) | y |
    Then the companion's output will look like that:
    """
    It looks like you are missing some configuration (2 variables). I will help you to sort this out.
    Let's fix this? (y)

    [1/1] Database

    DB_USER ? (root)
    DB_PASSWORD ? (changeme)

    DB_USER: root
    DB_PASSWORD: ****

    Write these values to .env? (y)
    2 variables written to .env.
    """
    And the file ".env" should contain:
    """
    DB_USER=root
    DB_PASSWORD=changeme
    """

  Scenario: It masks the pass phrase of an RSA key pair in the summary
    Given the file ".env.dist" contains:
    """
    ## JWT
    #+rsa-pair(JWT_PRIVATE_KEY_PATH JWT_PUBLIC_KEY_PATH JWT_PRIVATE_KEY_PASS_PHRASE)
    JWT_PRIVATE_KEY_PATH=.build/companienv-behat-private.pem
    JWT_PUBLIC_KEY_PATH=.build/companienv-behat-public.pem
    JWT_PRIVATE_KEY_PASS_PHRASE=
    """
    And the file ".build/companienv-behat-private.pem" does not exist
    And the file ".build/companienv-behat-public.pem" does not exist
    When I run the companion with the following answers:
      | Let's fix this? (y)                                                                                    | y        |
      | Generate a new RSA key pair for JWT_PRIVATE_KEY_PATH, JWT_PUBLIC_KEY_PATH, JWT_PRIVATE_KEY_PASS_PHRASE? (y) | y        |
      | Enter pass phrase to protect the keys:                                                                 | test1234 |
      | Write these values to .env? (y)                                                                        | y        |
    Then the companion's output will look like that:
    """
    It looks like you are missing some configuration (3 variables). I will help you to sort this out.
    Let's fix this? (y)

    [1/1] JWT

    Generate a new RSA key pair for JWT_PRIVATE_KEY_PATH, JWT_PUBLIC_KEY_PATH, JWT_PRIVATE_KEY_PASS_PHRASE? (y)
    Enter pass phrase to protect the keys:
    Generating the RSA key pair...

    JWT_PRIVATE_KEY_PATH: .build/companienv-behat-private.pem
    JWT_PUBLIC_KEY_PATH: .build/companienv-behat-public.pem
    JWT_PRIVATE_KEY_PASS_PHRASE: ****

    Write these values to .env? (y)
    3 variables written to .env.
    """
    And the file ".env" should contain:
    """
    JWT_PRIVATE_KEY_PATH=.build/companienv-behat-private.pem
    JWT_PUBLIC_KEY_PATH=.build/companienv-behat-public.pem
    JWT_PRIVATE_KEY_PASS_PHRASE=test1234
    """
