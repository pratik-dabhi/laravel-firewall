@props(['text', 'label' => null])
<x-firewall::icon-button icon="copy" :label="$label ?? __('firewall::dashboard.copy')" :data-fw-copy="$text" :data-fw-copied="__('firewall::dashboard.copied')"/>
