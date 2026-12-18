@chatting_with_the_assistant
Feature: Chatting with the shopping assistant
    In order to find and buy products by asking for them
    As a Visitor
    I want to talk to the assistant from any shop page

    Background:
        Given the store operates on a single channel in "United States"
        And the store has a product "Navy Tee" priced at "$20.00"

    @ui @javascript
    Scenario: Adding the product the assistant shows
        Given the assistant will show "Navy Tee" and answer "Here is the Navy Tee."
        When I open the shopping assistant
        And I ask "A navy tee"
        Then I should see "Here is the Navy Tee." in the conversation
        And I should see a product card for "Navy Tee"
        When I add "Navy Tee" from its card
        Then the card for "Navy Tee" should say it was added
        And my cart should contain "Navy Tee"

    @ui @javascript
    Scenario: Keeping the conversation across pages
        Given the assistant will show "Navy Tee" and answer "Here is the Navy Tee."
        When I open the shopping assistant
        And I ask "A navy tee"
        Then I should see "Here is the Navy Tee." in the conversation
        When I go back to the homepage
        Then I should see "Here is the Navy Tee." in the conversation
        And I should see a product card for "Navy Tee"

    @ui @javascript
    Scenario: Retrying after the assistant fails
        Given the assistant is unavailable
        When I open the shopping assistant
        And I ask "A navy tee"
        Then I should see an error I can retry

    @ui @javascript
    Scenario: Starting a new conversation
        Given the assistant will show "Navy Tee" and answer "Here is the Navy Tee."
        When I open the shopping assistant
        And I ask "A navy tee"
        Then I should see "Here is the Navy Tee." in the conversation
        When I start a new conversation
        Then I should not see "Here is the Navy Tee." in the conversation
        And I should see the welcome

    @ui @javascript
    Scenario: Keeping the conversation after signing in
        Given there is a customer account "shopper@example.com" identified by "sylius"
        And the assistant will show "Navy Tee" and answer "Here is the Navy Tee."
        When I open the shopping assistant
        And I ask "A navy tee"
        Then I should see "Here is the Navy Tee." in the conversation
        When I close the shopping assistant
        And I sign in as "shopper@example.com" with "sylius"
        And I open the shopping assistant
        Then I should see "Here is the Navy Tee." in the conversation

    @ui
    Scenario: The assistant steps aside once the day's spend cap is reached
        Given the assistant already spent today's cap
        When I visit the homepage
        Then I should not see the shopping assistant
