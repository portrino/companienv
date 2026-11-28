Feature:
  In order to enter valid numbers such as ports
  As a user
  I want variables marked with "number" to be asked as whole numbers within their range

  Scenario: It keeps the default number
    Given the file ".env.dist" contains:
    """
    ## Database
    #+number(DB_PORT):(1 65535)
    DB_PORT=3306
    """
    When I run the companion with the following answers:
      | Let's fix this? (y) | y    |
      | DB_PORT ? (3306)    | 3306 |
      | Write these values to .env? (y) | y |
    Then the file ".env" should contain:
    """
    DB_PORT=3306
    """

  Scenario: It asks a number without default
    Given the file ".env.dist" contains:
    """
    ## Database
    #+number(DB_PORT REDIS_PORT):(1 65535)
    DB_PORT=
    REDIS_PORT=6379
    """
    When I run the companion with the following answers:
      | Let's fix this? (y) | y    |
      | DB_PORT ?           | 3307 |
      | REDIS_PORT ? (6379) | 6380 |
      | Write these values to .env? (y) | y |
    Then the file ".env" should contain:
    """
    DB_PORT=3307
    REDIS_PORT=6380
    """
