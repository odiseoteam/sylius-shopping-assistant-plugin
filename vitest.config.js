import { defineConfig } from 'vitest/config';

export default defineConfig({
    test: {
        // Named explicitly: the test application's node_modules are full of other packages' tests.
        include: ['tests/JavaScript/**/*.test.js'],
        environment: 'jsdom',
    },
});
