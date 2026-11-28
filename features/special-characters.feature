Feature:
  In order to keep my existing configuration intact
  As a developer
  I want values with quotes, hashes and backslashes to survive a rewrite of the .env file

  Scenario: Existing values containing a hash are kept unchanged
    Given the file ".env.dist" contains:
    """
    ## Something
    SINGLE_QUOTED=
    DOUBLE_QUOTED=
    WITH_APOSTROPHE=
    UNQUOTED=
    PASSWORD=
    A_NEW_VARIABLE=
    OTHER_VARIABLE=
    """
    And the file ".env" contains:
    """
    SINGLE_QUOTED='pa#ss word'
    DOUBLE_QUOTED="pa#ss"
    WITH_APOSTROPHE="it's#secret"
    UNQUOTED=pa#ss
    PASSWORD=A*fv5~KB4m#2Z$_!2iTpn]Wm
    """
    When I run the companion with the following answers:
      | Let's fix this? (y) | y     |
      | A_NEW_VARIABLE ?    | value |
      | OTHER_VARIABLE ?    | other |
      | Write these values to .env? (y) | y |
    Then the file ".env" should contain:
    """
    SINGLE_QUOTED='pa#ss word'
    DOUBLE_QUOTED="pa#ss"
    WITH_APOSTROPHE="it's#secret"
    UNQUOTED=pa#ss
    PASSWORD=A*fv5~KB4m#2Z$_!2iTpn]Wm
    A_NEW_VARIABLE=value
    OTHER_VARIABLE=other
    """
    And the variable "WITH_APOSTROPHE" in ".env" should be "it's#secret"
    And the variable "UNQUOTED" in ".env" should be "pa#ss"
    And the variable "PASSWORD" in ".env" should be "A*fv5~KB4m#2Z$_!2iTpn]Wm"

  Scenario: Backslashes are not escaped again on every rewrite
    Given the file ".env.dist" contains:
    """
    ## Something
    NAMESPACE=
    REGEX=
    A_NEW_VARIABLE=
    OTHER_VARIABLE=
    """
    And the file ".env" contains:
    """
    NAMESPACE='App\Kernel'
    REGEX='^\d+$'
    """
    When I run the companion with the following answers:
      | Let's fix this? (y) | y     |
      | A_NEW_VARIABLE ?    | value |
      | OTHER_VARIABLE ?    | other |
      | Write these values to .env? (y) | y |
    Then the file ".env" should contain:
    """
    NAMESPACE='App\Kernel'
    REGEX='^\d+$'
    A_NEW_VARIABLE=value
    OTHER_VARIABLE=other
    """

  Scenario: Answers with special characters are written so they read back unchanged
    Given the file ".env.dist" contains:
    """
    ## Something
    PASSWORD=
    NAMESPACE=
    OTHER_VARIABLE=
    """
    When I run the companion with the following answers:
      | Let's fix this? (y) | y            |
      | PASSWORD ?          | it's#s3cr\et |
      | NAMESPACE ?         | App\Kernel   |
      | OTHER_VARIABLE ?    | other        |
      | Write these values to .env? (y) | y |
    Then the variable "PASSWORD" in ".env" should be "it's#s3cr\et"
    And the variable "NAMESPACE" in ".env" should be "App\Kernel"

  Scenario: A password entered in the wizard is wrapped in single quotes
    Given the file ".env.dist" contains:
    """
    ## Database
    DB_PASSWORD=
    DB_USER=
    """
    When I run the companion with the following answers:
      | Let's fix this? (y) | y                        |
      | DB_PASSWORD ?       | A*fv5~KB4m#2Z$_!2iTpn]Wm |
      | DB_USER ?           | y="7'\n                  |
      | Write these values to .env? (y) | y |
    Then the file ".env" should contain:
    """
    DB_PASSWORD='A*fv5~KB4m#2Z$_!2iTpn]Wm'
    DB_USER='y="7'"'"'\n'
    """
    And the variable "DB_PASSWORD" in ".env" should be "A*fv5~KB4m#2Z$_!2iTpn]Wm"

  Scenario: Multiline values in the .env.dist and .env are read and kept
    Given the file ".env.dist" contains:
    """
    ## Something
    CERTIFICATE="-----BEGIN-----
    abc#def
    -----END-----"
    A_NEW_VARIABLE=
    """
    And the file ".env" contains:
    """
    CERTIFICATE="-----BEGIN-----
    A_NEW_VARIABLE=fake
    -----END-----"
    """
    When I run the companion with the following answers:
      | Let's fix this? (y) | y     |
      | A_NEW_VARIABLE ?    | value |
      | Write these values to .env? (y) | y |
    Then the file ".env" should contain:
    """
    CERTIFICATE="-----BEGIN-----
    A_NEW_VARIABLE=fake
    -----END-----"
    A_NEW_VARIABLE=value
    """
