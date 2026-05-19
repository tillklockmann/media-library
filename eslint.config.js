import vue from 'eslint-plugin-vue';
import vueTsConfig from '@vue/eslint-config-typescript';
import prettier from 'eslint-config-prettier';

export default [
    {
        ignores: [
            'node_modules/**',
            'public/build/**',
            'vendor/**',
            'storage/**',
            'bootstrap/cache/**',
        ],
    },
    ...vue.configs['flat/recommended'],
    ...vueTsConfig(),
    prettier,
    {
        rules: {
            'vue/multi-word-component-names': 'off',
        },
    },
];
