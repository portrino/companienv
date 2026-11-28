Feature:
  In order to switch features on or off
  As a user
  I want variables marked with "boolean" to be asked as yes/no, written in the notation of the .env.dist

  Scenario: It keeps the notation of the default
    Given the file ".env.dist" contains:
    """
    ## Features
    #+boolean(INTERCOM_ENABLED APP_DEBUG CACHE_ENABLED NEW_FEATURE)
    INTERCOM_ENABLED=false
    APP_DEBUG=1
    CACHE_ENABLED=On
    NEW_FEATURE=
    """
    When I run the companion with the following answers:
      | Let's fix this? (y)         | y   |
      | INTERCOM_ENABLED ? (no)     | yes |
      | APP_DEBUG ? (yes)           | n   |
      | CACHE_ENABLED ? (yes)       |     |
      | NEW_FEATURE ? (no)          | y   |
      | Write these values to .env? (y) | y |
    Then the file ".env" should contain:
    """
    INTERCOM_ENABLED=true
    APP_DEBUG=0
    CACHE_ENABLED=on
    NEW_FEATURE=true
    """

  Scenario: It enables the variables of an "only-if" condition
    Given the file ".env.dist" contains:
    """
    ## Support
    #+boolean(INTERCOM_ENABLED)
    #+only-if(INTERCOM_APPLICATION_ID):(INTERCOM_ENABLED=true)
    INTERCOM_ENABLED=false
    INTERCOM_APPLICATION_ID=none
    """
    And the file ".env" contains:
    """
    INTERCOM_ENABLED=true
    """
    When I run the companion with the following answers:
      | Let's fix this? (y)               | y      |
      | INTERCOM_APPLICATION_ID ? (none)  | app-id |
      | Write these values to .env? (y) | y |
    Then the file ".env" should contain:
    """
    INTERCOM_ENABLED=true
    INTERCOM_APPLICATION_ID=app-id
    """
