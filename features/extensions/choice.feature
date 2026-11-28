Feature:
  In order to pick a valid value quickly
  As a user
  I want to get the values of a "choice" attribute suggested, but still be able to enter my own value

  Scenario: It suggests the values and keeps the default if nothing is entered
    Given the file ".env.dist" contains:
    """
    ## TYPO3
    #+choice(TYPO3_CONTEXT):(Production Development/Staging Development/Local)
    TYPO3_CONTEXT=Development/Local
    """
    When I run the companion with the following answers:
      | Let's fix this? (y)                  | y                 |
      | TYPO3_CONTEXT ? (Development/Local)  | Development/Local |
      | Write these values to .env? (y) | y |
    Then the file ".env" should contain:
    """
    TYPO3_CONTEXT=Development/Local
    """

  Scenario: It accepts a custom value that is not in the list
    Given the file ".env.dist" contains:
    """
    ## TYPO3
    #+choice(TYPO3_CONTEXT):(Production Development/Staging Development/Local)
    TYPO3_CONTEXT=
    """
    When I run the companion with the following answers:
      | Let's fix this? (y) | y                    |
      | TYPO3_CONTEXT ?     | Development/Local/AB |
      | Write these values to .env? (y) | y |
    Then the file ".env" should contain:
    """
    TYPO3_CONTEXT=Development/Local/AB
    """
