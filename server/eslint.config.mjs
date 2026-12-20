// Deliberately short lists without ambiguous browser names such as "name", "event" or "status":
// a typo is reported, a new name is added here on purpose.
const readonly = (names) => Object.fromEntries(names.split(' ').map((name) => [name, 'readonly']));
const shared = 'URL WebSocket clearInterval clearTimeout console fetch setInterval setTimeout';
const browser = readonly(`${shared} document history localStorage location matchMedia navigator performance
 requestAnimationFrame sessionStorage window AbortController AbortSignal Blob Event File FileReader FormData
 URLSearchParams`.replaceAll('\n', ''));
const node = readonly(`${shared} Buffer performance process`);

const rawHtml = 'Text goes into the page with textContent, never as HTML.';
const rawHtmlNames = '/^(innerHTML|outerHTML|insertAdjacentHTML|setHTMLUnsafe|createContextualFragment|srcdoc)$/';
// The one exception: admin.js refreshes the status boxes with fixed markup from our own server.
const statusBox = ':not([object.arguments.0.left.value="sc-"])';

const correctness = {
  'no-undef': 'error', 'no-unused-vars': 'error', 'prefer-const': 'error', eqeqeq: 'error', 'no-var': 'error',
  'no-dupe-keys': 'error', 'no-dupe-else-if': 'error', 'no-duplicate-case': 'error', 'no-unreachable': 'error',
  'no-fallthrough': 'error', 'no-const-assign': 'error', 'no-redeclare': 'error', 'no-self-assign': 'error',
  'no-self-compare': 'error', 'no-unsafe-negation': 'error', 'no-unsafe-finally': 'error', 'valid-typeof': 'error',
  'use-isnan': 'error', 'no-cond-assign': 'error', 'no-constant-condition': 'error', 'no-empty': 'error',
  'no-unused-expressions': 'error', 'no-import-assign': 'error', 'no-this-before-super': 'error',
  'no-eval': 'error', 'no-implied-eval': 'error', 'no-new-func': 'error', 'no-script-url': 'error',
  'no-restricted-syntax': ['error',
    { selector: `MemberExpression[computed=false][property.name=${rawHtmlNames}]${statusBox}`, message: rawHtml },
    { selector: `MemberExpression[computed=true][property.value=${rawHtmlNames}]`, message: rawHtml },
    { selector: `Property[key.name=${rawHtmlNames}]`, message: rawHtml },
    { selector: 'MemberExpression[object.name="document"][property.name=/^(write|writeln)$/]', message: rawHtml },
  ],
};
const size = {
  'max-lines': ['error', 300], 'max-lines-per-function': ['error', 50], complexity: ['error', 10],
  'max-depth': ['error', 4], 'max-params': ['error', 4], 'max-len': ['error', 120],
};
const languageOptions = { ecmaVersion: 2024, sourceType: 'module' };
const linterOptions = { reportUnusedDisableDirectives: 'error' };

export default [
  {
    files: ['public/**/*.js'],
    languageOptions: { ...languageOptions, globals: browser },
    linterOptions,
    rules: { ...correctness, ...size },
  },
  {
    files: ['tests/browser/**/*.mjs', 'eslint.config.mjs'],
    languageOptions: { ...languageOptions, globals: node },
    linterOptions,
    rules: { ...correctness, ...size, 'max-len': 'off' },
  },
];
