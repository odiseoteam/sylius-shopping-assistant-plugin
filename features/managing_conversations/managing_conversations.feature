@managing_conversations
Feature: Managing the assistant's conversations
    In order to see what shoppers ask and what the assistant sold
    As an Administrator
    I want to browse and read the assistant's conversations

    Background:
        Given the store operates on a single channel in "United States"
        And the store has a product "Navy Tee" priced at "$20.00"
        And I am logged in as an administrator

    @ui
    Scenario: Browsing the conversations
        Given a visitor asked the assistant "Do you have a navy tee?"
        And another visitor asked the assistant "What is your return policy?"
        When I browse conversations
        Then I should see 2 conversations in the list
        And I should see a conversation that started with "Do you have a navy tee?"
        And the "Shopping Assistant" menu should link to "Statistics" and "Conversations"

    @ui
    Scenario: Filtering the conversations that reached the cart
        Given a visitor asked the assistant "Add the navy tee" and it added "Navy Tee" to the cart
        And another visitor asked the assistant "What is your return policy?"
        When I browse conversations
        And I filter them by stage "In cart"
        Then I should see 1 conversation in the list
        And I should see a conversation that started with "Add the navy tee"

    @ui
    Scenario: Filtering the conversations whose order awaits payment
        Given a visitor asked the assistant "Add the navy tee, I pay later" and it added "Navy Tee" to the cart
        And another visitor asked the assistant "I want the navy tee", it added "Navy Tee" to the cart and the order awaits payment
        When I browse conversations
        And I filter them by stage "Awaiting payment"
        Then I should see 1 conversation in the list
        And I should see a conversation that started with "I want the navy tee"

    @ui
    Scenario: Reading a conversation
        Given a visitor asked the assistant "Do you have a navy tee?" and it answered "Yes, the Navy Tee."
        When I view that conversation
        Then I should see "Do you have a navy tee?" in the transcript
        And I should see "Yes, the Navy Tee." in the transcript
        And it should be from a guest

    @ui
    Scenario: Deleting a conversation
        Given a visitor asked the assistant "Do you have a navy tee?"
        And another visitor asked the assistant "What is your return policy?"
        When I browse conversations
        And I delete the conversation that started with "Do you have a navy tee?"
        Then I should see 1 conversation in the list
        And I should not see a conversation that started with "Do you have a navy tee?"

    @ui @javascript
    Scenario: Deleting conversations in bulk
        Given a visitor asked the assistant "Do you have a navy tee?"
        And another visitor asked the assistant "What is your return policy?"
        And another visitor asked the assistant "Do you ship abroad?"
        When I browse conversations
        And I check the conversations that started with "Do you have a navy tee?" and "Do you ship abroad?"
        And I delete them
        Then I should see 1 conversation in the list
        And I should see a conversation that started with "What is your return policy?"
