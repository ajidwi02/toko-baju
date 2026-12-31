<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Symfony\Component\Process\Process;
use Tests\TestCase;

class RegisterPageFrontendTest extends TestCase
{
    use RefreshDatabase;

    public function test_register_page_uses_dedicated_retro_layout_and_assets()
    {
        $this->get('/register')
            ->assertOk()
            ->assertSee('css/base.css')
            ->assertSee('css/register.css')
            ->assertSee('js/register.js')
            ->assertSee('register-frame', false)
            ->assertSee('register-poster', false)
            ->assertSee('register-slip', false)
            ->assertSee('register-pass', false)
            ->assertSee('register-pass__tee', false)
            ->assertSee('Kartu anggota')
            ->assertSee('Formulir pendaftaran')
            ->assertSee('Daftar jadi anggota.')
            ->assertSee('Buat akun baru')
            ->assertDontSee('@vite', false)
            ->assertDontSee('min-h-screen', false)
            ->assertDontSee('css/auth.css')
            ->assertDontSee('js/auth.js')
            ->assertDontSee('css/orders.css')
            ->assertDontSee('Already registered?');

        $this->get('/login')
            ->assertOk()
            ->assertDontSee('css/register.css')
            ->assertDontSee('js/register.js')
            ->assertSee('Nota masuk');
    }

    public function test_register_form_keeps_auth_contract_and_accessibility_attributes()
    {
        $response = $this->get('/register');

        $response->assertOk()
            ->assertSee('method="POST"', false)
            ->assertSee('action="'.e(route('register')).'"', false)
            ->assertSee('name="_token"', false)
            ->assertSee('name="name"', false)
            ->assertSee('name="email"', false)
            ->assertSee('name="password"', false)
            ->assertSee('name="password_confirmation"', false)
            ->assertSee('autocomplete="name"', false)
            ->assertSee('autocomplete="email"', false)
            ->assertSee('autocomplete="new-password"', false)
            ->assertSee('id="register-form"', false)
            ->assertSee('data-register-form', false)
            ->assertSee('data-submit', false)
            ->assertSee('data-password-match', false)
            ->assertSee('href="'.e(route('login')).'"', false)
            ->assertSee('href="'.e(route('home')).'"', false)
            ->assertSee('Nama')
            ->assertSee('Email')
            ->assertSee('Kata sandi')
            ->assertSee('Ulangi kata sandi')
            ->assertSee('Sudah punya akun?')
            ->assertSee('Masuk')
            ->assertSee('Daftar')
            ->assertSee('aria-controls="password"', false)
            ->assertSee('aria-controls="password_confirmation"', false)
            ->assertDontSee('Periksa kembali isian Anda.');

        $html = $response->getContent();

        $this->assertSame(2, substr_count($html, 'data-password-toggle'));
        $this->assertSame(2, substr_count($html, 'aria-label="Tampilkan kata sandi"'));
    }

    public function test_register_validation_errors_show_summary_old_input_and_invalid_state()
    {
        User::factory()->create(['email' => 'terdaftar@example.com']);

        $this->from(route('register'))
            ->followingRedirects()
            ->post(route('register'), [
                'name' => 'Calon Anggota',
                'email' => 'terdaftar@example.com',
                'password' => 'rahasia123',
                'password_confirmation' => 'beda12345',
            ])
            ->assertOk()
            ->assertSee('Periksa kembali isian Anda.')
            ->assertSee('role="alert"', false)
            ->assertSee('value="Calon Anggota"', false)
            ->assertSee('value="terdaftar@example.com"', false)
            ->assertSee('id="email-error"', false)
            ->assertSee('id="password-error"', false)
            ->assertSee('aria-invalid="true"', false)
            ->assertDontSee('rahasia123')
            ->assertDontSee('beda12345');
    }

    public function test_register_assets_follow_static_retro_rules()
    {
        $css = file_get_contents(public_path('css/register.css'));
        $js = file_get_contents(public_path('js/register.js'));

        $this->assertIsString($css);
        $this->assertIsString($js);

        $css = preg_replace('/\/\*.*?\*\//s', '', $css);
        $this->assertIsString($css);

        $this->assertDoesNotMatchRegularExpression('/#[0-9A-Fa-f]{3,8}\b/', $css);
        $this->assertStringNotContainsString('@import', $css);
        $this->assertStringNotContainsString('overflow-x', $css);
        $this->assertStringNotContainsString('!important', $css);
        $this->assertDoesNotMatchRegularExpression('/(?<![\w-])white(?![\w-])/', $css);
        $this->assertStringNotContainsString('@media print', $css);
        $this->assertStringNotContainsString('infinite', $css);
        $this->assertStringNotContainsString('backdrop-filter', $css);
        $this->assertStringNotContainsString('parallax', $css);
        $this->assertSame(substr_count($css, '{'), substr_count($css, '}'));

        $this->assertSame(6, preg_match_all('/@keyframes\s+register-/', $css));

        foreach ([
            'register-frame-in',
            'register-fade-in',
            'register-drop-in',
            'register-tag-in',
            'register-bar-in',
            'register-rise-in',
        ] as $name) {
            $this->assertStringContainsString('@keyframes '.$name.' {', $css);
        }

        $this->assertSame(1, preg_match_all('/prefers-reduced-motion/', $css));
        $this->assertMatchesRegularExpression('/@media \(prefers-reduced-motion: reduce\)\s*\{.*\}\s*$/s', $css);

        $reducedStart = strpos($css, '@media (prefers-reduced-motion: reduce)');
        $this->assertIsInt($reducedStart);

        $reduced = substr($css, $reducedStart);
        $this->assertStringContainsString('animation: none;', $reduced);
        $this->assertStringContainsString('transition:', $reduced);
        $this->assertStringContainsString('transform: none;', $reduced);

        preg_match_all('/([^{}]+)\{/', $css, $selectorMatches);
        $checkedSelectors = 0;

        foreach ($selectorMatches[1] as $selectorList) {
            $selectorList = trim($selectorList);

            if ($selectorList === '' || $selectorList[0] === '@' || preg_match('/^(from|to|[\d.]+%)$/', $selectorList)) {
                continue;
            }

            foreach (explode(',', $selectorList) as $selector) {
                $selector = trim($selector);

                $this->assertStringStartsWith('.register-', $selector, 'Selector non-register tidak diizinkan: '.$selector);
                $checkedSelectors++;
            }
        }

        $this->assertGreaterThan(60, $checkedSelectors);
        $this->assertStringContainsString('[data-state="match"]', $css);
        $this->assertStringContainsString('is-enhanced', $css);
        $this->assertStringContainsString('min-width: 920px', $css);

        $this->assertStringContainsString('(function () {', $js);
        $this->assertStringContainsString('"use strict";', $js);
        $this->assertStringContainsString('Array.prototype.forEach.call', $js);
        $this->assertStringContainsString('data-register-form', $js);
        $this->assertStringContainsString('data-password-toggle', $js);
        $this->assertStringContainsString('data-password-match', $js);
        $this->assertStringContainsString('Kata sandi cocok.', $js);
        $this->assertStringContainsString('Kata sandi belum cocok.', $js);
        $this->assertStringContainsString('Mendaftarkan...', $js);
        $this->assertStringContainsString('pageshow', $js);
        $this->assertStringContainsString('event.preventDefault()', $js);
        $this->assertStringNotContainsString('=>', $js);
        $this->assertStringNotContainsString('const ', $js);
        $this->assertStringNotContainsString('let ', $js);
        $this->assertStringNotContainsString('fetch(', $js);
        $this->assertStringNotContainsString('XMLHttpRequest', $js);
        $this->assertStringNotContainsString('console.', $js);
        $this->assertStringNotContainsString('innerHTML', $js);
    }

    public function test_register_script_toggles_passwords_shows_match_and_guards_submit()
    {
        $harness = <<<'JS'
"use strict";

var assert = require("assert");
var fs = require("fs");
var vm = require("vm");
var jsPath = __REGISTER_JS_PATH__;
var code = fs.readFileSync(jsPath, "utf8");

function makeClassList() {
  var classes = {};

  return {
    add: function (name) {
      classes[name] = true;
    },
    remove: function (name) {
      delete classes[name];
    },
    contains: function (name) {
      return classes[name] === true;
    }
  };
}

function makeElement(options) {
  options = options || {};

  var listeners = {};
  var attrs = {};
  var attrName;

  for (attrName in (options.attrs || {})) {
    if (Object.prototype.hasOwnProperty.call(options.attrs, attrName)) {
      attrs[attrName] = String(options.attrs[attrName]);
    }
  }

  return {
    classList: options.classList || null,
    disabled: options.disabled === true,
    hidden: options.hidden === true,
    textContent: options.textContent || "",
    type: options.type || "",
    value: options.value || "",
    getAttribute: function (name) {
      return Object.prototype.hasOwnProperty.call(attrs, name) ? attrs[name] : null;
    },
    setAttribute: function (name, value) {
      attrs[name] = String(value);
    },
    removeAttribute: function (name) {
      delete attrs[name];
    },
    addEventListener: function (type, handler) {
      (listeners[type] = listeners[type] || []).push(handler);
    },
    dispatch: function (type, event) {
      var list = listeners[type] || [];
      var i;

      for (i = 0; i < list.length; i++) {
        list[i](event);
      }
    }
  };
}

function makeSubmitEvent() {
  var prevented = false;

  return {
    preventDefault: function () {
      prevented = true;
    },
    isPrevented: function () {
      return prevented;
    }
  };
}

function buildContext(options) {
  options = options || {};

  var form = null;
  var password = makeElement({ type: "password" });
  var confirmation = makeElement({ type: "password" });
  var match = makeElement({ hidden: true });
  var submit = makeElement({ textContent: "Daftar" });
  var toggleOne = makeElement({
    attrs: {
      "aria-controls": "password",
      "aria-pressed": "false",
      "aria-label": "Tampilkan kata sandi"
    },
    textContent: "Lihat"
  });
  var toggleTwo = makeElement({
    attrs: {
      "aria-controls": "password_confirmation",
      "aria-pressed": "false",
      "aria-label": "Tampilkan kata sandi"
    },
    textContent: "Lihat"
  });
  var documentObj;
  var windowObj;

  if (options.withForm !== false) {
    form = makeElement({ classList: makeClassList() });
    form.querySelector = function (selector) {
      if (selector === "[data-password-match]") {
        return match;
      }

      if (selector === "[data-submit]") {
        return submit;
      }

      return null;
    };
    form.querySelectorAll = function (selector) {
      if (selector === "[data-password-toggle]") {
        return { 0: toggleOne, 1: toggleTwo, length: 2 };
      }

      return [];
    };
  }

  documentObj = {
    querySelector: function (selector) {
      return selector === "[data-register-form]" ? form : null;
    },
    getElementById: function (id) {
      if (id === "password") {
        return password;
      }

      if (id === "password_confirmation") {
        return confirmation;
      }

      return null;
    }
  };

  windowObj = makeElement();

  vm.runInNewContext(code, { window: windowObj, document: documentObj }, { filename: jsPath });

  return {
    form: function () {
      return form;
    },
    password: password,
    confirmation: confirmation,
    match: match,
    submit: submit,
    toggleOne: toggleOne,
    toggleTwo: toggleTwo,
    window: windowObj
  };
}

var ctx = buildContext();
var form = ctx.form();
var firstSubmit;
var secondSubmit;

assert.strictEqual(form.classList.contains("is-enhanced"), true);

ctx.toggleOne.dispatch("click");
assert.strictEqual(ctx.password.type, "text");
assert.strictEqual(ctx.toggleOne.getAttribute("aria-pressed"), "true");
assert.strictEqual(ctx.toggleOne.getAttribute("aria-label"), "Sembunyikan kata sandi");
assert.strictEqual(ctx.toggleOne.textContent, "Tutup");
assert.strictEqual(ctx.confirmation.type, "password");
assert.strictEqual(ctx.toggleTwo.textContent, "Lihat");

ctx.toggleOne.dispatch("click");
assert.strictEqual(ctx.password.type, "password");
assert.strictEqual(ctx.toggleOne.getAttribute("aria-pressed"), "false");
assert.strictEqual(ctx.toggleOne.getAttribute("aria-label"), "Tampilkan kata sandi");
assert.strictEqual(ctx.toggleOne.textContent, "Lihat");

ctx.toggleTwo.dispatch("click");
assert.strictEqual(ctx.confirmation.type, "text");
assert.strictEqual(ctx.toggleTwo.getAttribute("aria-pressed"), "true");
assert.strictEqual(ctx.toggleTwo.getAttribute("aria-label"), "Sembunyikan kata sandi");
assert.strictEqual(ctx.toggleTwo.textContent, "Tutup");
assert.strictEqual(ctx.password.type, "password");
assert.strictEqual(ctx.toggleOne.textContent, "Lihat");

ctx.confirmation.value = "";
ctx.confirmation.dispatch("input");
assert.strictEqual(ctx.match.hidden, true);
assert.strictEqual(ctx.match.textContent, "");
assert.strictEqual(ctx.match.getAttribute("data-state"), null);

ctx.password.value = "rahasia123";
ctx.confirmation.value = "rahasia123";
ctx.confirmation.dispatch("input");
assert.strictEqual(ctx.match.hidden, false);
assert.strictEqual(ctx.match.getAttribute("data-state"), "match");
assert.strictEqual(ctx.match.textContent, "Kata sandi cocok.");

ctx.confirmation.value = "beda12345";
ctx.confirmation.dispatch("input");
assert.strictEqual(ctx.match.hidden, false);
assert.strictEqual(ctx.match.getAttribute("data-state"), "mismatch");
assert.strictEqual(ctx.match.textContent, "Kata sandi belum cocok.");

ctx.confirmation.value = "";
ctx.confirmation.dispatch("input");
assert.strictEqual(ctx.match.hidden, true);
assert.strictEqual(ctx.match.textContent, "");
assert.strictEqual(ctx.match.getAttribute("data-state"), null);

firstSubmit = makeSubmitEvent();
form.dispatch("submit", firstSubmit);
assert.strictEqual(firstSubmit.isPrevented(), false);
assert.strictEqual(form.classList.contains("is-submitting"), true);
assert.strictEqual(form.getAttribute("aria-busy"), "true");
assert.strictEqual(ctx.submit.disabled, true);
assert.strictEqual(ctx.submit.textContent, "Mendaftarkan...");

secondSubmit = makeSubmitEvent();
form.dispatch("submit", secondSubmit);
assert.strictEqual(secondSubmit.isPrevented(), true);

ctx.window.dispatch("pageshow", { persisted: false });
assert.strictEqual(form.classList.contains("is-submitting"), true);
assert.strictEqual(form.getAttribute("aria-busy"), "true");
assert.strictEqual(ctx.submit.disabled, true);
assert.strictEqual(ctx.submit.textContent, "Mendaftarkan...");

ctx.window.dispatch("pageshow", { persisted: true });
assert.strictEqual(form.classList.contains("is-submitting"), false);
assert.strictEqual(form.getAttribute("aria-busy"), null);
assert.strictEqual(ctx.submit.disabled, false);
assert.strictEqual(ctx.submit.textContent, "Daftar");

assert.doesNotThrow(function () {
  buildContext({ withForm: false });
});

console.log("register-js-ok");
JS;

        $script = str_replace('__REGISTER_JS_PATH__', json_encode(public_path('js/register.js')), $harness);

        $process = new Process(['node', '-'], base_path(), null, $script, 30);
        $process->run();

        $this->assertSame(0, $process->getExitCode(), $process->getErrorOutput().$process->getOutput());
        $this->assertSame('register-js-ok', trim($process->getOutput()));
    }
}
