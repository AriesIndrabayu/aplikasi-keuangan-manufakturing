import js from "@eslint/js";
import globals from "globals";
import vue from "eslint-plugin-vue";

export default [
    {
        ignores: [
            "node_modules/**",
            "dist/**",
            "coverage/**",
        ],
    },

    {
        files: ["src/**/*.{js,vue}"],
        ...js.configs.recommended,
    },

    ...vue.configs["flat/recommended"],

    {
        files: ["src/**/*.{js,vue}"],
        languageOptions: {
            ecmaVersion: "latest",
            sourceType: "module",
            globals: {
                ...globals.browser,
                ...globals.node,
            },
        },
        rules: {
            "no-unused-vars": "warn",
            "no-console": "off",
            "no-debugger": "warn",
        },
    },
];