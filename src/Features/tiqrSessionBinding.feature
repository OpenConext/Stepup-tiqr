Feature: A tiqr authentication must only complete the SAML request of the user that authenticated
  As a service provider
  I need a successful tiqr authentication to be bound to the user that performed it
  So that the proof of one user can not be used to complete the authentication request of another user

  Background:
    Given "attacker" has a registered tiqr token
    And "victim" has a registered tiqr token

  Scenario: The authentication of one user does not complete a pending request of another user in the same session
    # The attacker starts a request for himself and leaves the challenge open
    When "attacker" starts an authentication on the demo SP
    Then I should see "Log in with tiqr"
    And I remember the tiqr challenge shown for "attacker"
    # A request for the victim replaces it in the same browser session (the victim first factor was passed)
    When "victim" starts an authentication on the demo SP
    Then I should see "Log in with tiqr"
    # The attacker answers the first challenge with his own token
    When the app of "attacker" answers the challenge shown for "attacker"
    Then we have a authenticated user
    # The browser continues the request that is pending: that is the request for the victim
    When I am on "/authentication"
    Then the page does not contain a successful SAMLResponse

  Scenario: Two completed transactions in a row do not chain
    When "attacker" starts an authentication on the demo SP
    And I remember the tiqr challenge shown for "attacker"
    And the app of "attacker" answers the challenge shown for "attacker"
    And I am on "/authentication"
    Then the page contains a successful SAMLResponse for "attacker"
    When I press "Submit"
    Then the service provider response is for "attacker"
    # The transaction ended with an empty session: PHP expires the session cookie (not done by the test session storage)
    When the browser drops its expired session cookie
    And "victim" starts an authentication on the demo SP
    Then I should see "Log in with tiqr"
    And the page does not contain a successful SAMLResponse

  Scenario: Two completed transactions in a row do not chain when the browser keeps its session cookie
    When "attacker" starts an authentication on the demo SP
    And I remember the tiqr challenge shown for "attacker"
    And the app of "attacker" answers the challenge shown for "attacker"
    And I am on "/authentication"
    Then the page contains a successful SAMLResponse for "attacker"
    When I press "Submit"
    Then the service provider response is for "attacker"
    # Same session id: the authentication of the attacker is still known to tiqr for this session.
    # The victim must either be asked to authenticate, or the request must be rejected.
    When "victim" starts an authentication on the demo SP
    Then the page shows a tiqr challenge or a failed SAMLResponse

  Scenario: The victim can still authenticate with his own token when a request of another user was replaced
    When "attacker" starts an authentication on the demo SP
    And I remember the tiqr challenge shown for "attacker"
    And "victim" starts an authentication on the demo SP
    And I remember the tiqr challenge shown for "victim"
    And the app of "victim" answers the challenge shown for "victim"
    Then we have a authenticated user
    When I am on "/authentication"
    Then the page contains a successful SAMLResponse for "victim"
    When I press "Submit"
    Then the service provider response is for "victim"

  Scenario: A user can not answer the challenge of another user
    When "victim" starts an authentication on the demo SP
    And I remember the tiqr challenge shown for "victim"
    And the app of "attacker" answers the challenge shown for "victim" as user "attacker"
    Then we have the authentication error 'INVALID_USER'
    When I am on "/authentication"
    Then the page does not contain a successful SAMLResponse
