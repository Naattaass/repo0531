<?php

declare(strict_types=1);

require_once __DIR__ . '/../vendor/autoload.php';

function OczyscHtml(string $tresc): string

{
    $config = HTMLPurifier_Config::createDefault();
    $config->set('Core.Encoding', 'UTF-8');
    $config->set('Cache.SerializerPath', sys_get_temp_dir());

    // dozwolone elementy
    $config->set('HTML.AllowedElements', implode(',', [
        'section', 'article', 'h1', 'h2', 'h3', 'h4', 'p', 'strong', 'em',
        'ul', 'ol', 'li', 'table', 'caption', 'thead', 'tbody', 'tr', 'th', 'td',
        'a', 'img', 'figure', 'figcaption', 'iframe', 'hr', 'br', 'span',
        'dl', 'dt', 'dd', 'blockquote', 'code', 'pre',
        'form', 'label', 'button', 'select', 'option', 'input', 'textarea',
    ]));

    // dozwolone atrybuty, *class i *id 
    $config->set('HTML.AllowedAttributes', implode(',', [
        '*.class', '*.id', '*.style',
        'img.src', 'img.alt', 'img.width', 'img.height',
        'a.href', 'a.title', 'a.target', 'a.rel',
        'iframe.src', 'iframe.title', 'iframe.allow',
        'iframe.allowfullscreen', 'iframe.loading',
        'input.type', 'input.name', 'input.value', 'input.placeholder',
        'input.required', 'input.min', 'input.max', 'input.step', 'input.autocomplete',
        'select.name', 'select.required', 'option.value',
        'textarea.name', 'textarea.required', 'textarea.minlength', 'textarea.maxlength',
        'button.type', 'label.for', 'form.method', 'form.action',
        'section.aria-labelledby', 'p.aria-live', 'button.aria-pressed',
        'button.aria-expanded', 'p.role', 'button.type',
    ]));

    // do zachowania atrybutów
    $config->set('Attr.EnableID', true);

    // do zachowania targetów (obecna karta/nowa karta)
    $config->set('HTML.TargetBlank', false);
    $config->set('Attr.AllowedFrameTargets', ['_self', '_blank']);

    // gezpieczne źródła iframe
    $config->set('HTML.SafeIframe', true);
    $config->set('URI.SafeIframeRegexp',
        '%^(https?:)?//(www\.)?(youtube-nocookie\.com|youtube\.com)/embed/%');

    $purifier = new HTMLPurifier($config);
    return (string) $purifier->purify($tresc);
}

