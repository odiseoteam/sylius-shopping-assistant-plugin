@viewing_statistics
Feature: Viewing the assistant's statistics
    In order to know what the assistant brings to the store
    As an Administrator
    I want to see how its conversations went

    Background:
        Given the store operates on a single channel in "United States"
        And the store has a product "Navy Tee" priced at "$20.00"
        And I am logged in as an administrator

    @ui
    Scenario: Seeing how the conversations went
        Given a visitor asked the assistant "Add the navy tee" and it added "Navy Tee" to the cart
        And another visitor asked the assistant "What is your return policy?"
        When I view the assistant's statistics
        Then the "Conversations" statistic should be "2"
        And the "Added to cart" statistic should be "1"
