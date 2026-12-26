<?php

namespace App\Services\System;

use App\Models\UiThemeAssignment;
use App\Models\UiThemeSetting;
use Illuminate\Support\HtmlString;

class ThemeCssBuilderService
{
    public function buildHeadStyles(): HtmlString
    {
        $map = UiThemeAssignment::getMappedStyles();
        $globalSetting = UiThemeSetting::current();
        $rules = [];

        for ($i = 1; $i <= 4; $i++) {
            $cfg = $map["stat_card_{$i}"] ?? null;
            $rules[] = $this->buildRule("[data-stat-theme='stat_card_{$i}'], .app-grad-card-{$i}", $cfg, false);
            $rules[] = $this->buildRule(".dark [data-stat-theme='stat_card_{$i}'], .dark .app-grad-card-{$i}", $cfg, true);
        }

        for ($i = 1; $i <= 5; $i++) {
            $chartCfg = $map["chart_box_{$i}"] ?? null;
            $gridIndex = $i + 1;

            $lightChart = implode(', ', [
                "[data-chart-theme='chart_box_{$i}'] .fi-section",
                "[data-chart-theme='chart_box_{$i}']",
                ".fi-wi > div:nth-child({$gridIndex}) .fi-section",
                ".fi-sc > div:nth-child({$gridIndex}) .fi-section",
                ".fi-grid > div:nth-child({$gridIndex}) .fi-section",
            ]);

            $darkChart = implode(', ', [
                ".dark [data-chart-theme='chart_box_{$i}'] .fi-section",
                ".dark [data-chart-theme='chart_box_{$i}']",
                ".dark .fi-wi > div:nth-child({$gridIndex}) .fi-section",
                ".dark .fi-sc > div:nth-child({$gridIndex}) .fi-section",
                ".dark .fi-grid > div:nth-child({$gridIndex}) .fi-section",
            ]);

            $rules[] = $this->buildRule($lightChart, $chartCfg, false);
            $rules[] = $this->buildRule($darkChart, $chartCfg, true);

            $flowCfg = $map["flow_step_{$i}"] ?? null;
            $rules[] = $this->buildRule(".flow-step-btn-{$i}", $flowCfg, false);
            $rules[] = $this->buildRule(".dark .flow-step-btn-{$i}", $flowCfg, true);
        }

        $hoverCss = $globalSetting->enable_hover_lift
            ? ".fi-section, .fi-wi-stats-overview-stat, [data-stat-theme], .app-grad-card, [class*='flow-step-btn-'] { transition: transform 0.22s cubic-bezier(0.22, 1, 0.36, 1), box-shadow 0.22s ease !important; }\n.fi-section:hover, .fi-wi-stats-overview-stat:hover, [data-stat-theme]:hover, .app-grad-card:hover, [class*='flow-step-btn-']:hover { transform: translateY(-4px) !important; box-shadow: 0 14px 26px -6px rgba(15, 23, 42, 0.22) !important; }"
            : '';

        $compiledCss = implode("\n", array_filter($rules));

        return new HtmlString("<style>\n.fi-section, .fi-wi-stats-overview-stat { border-radius: 0.9rem !important; }\n{$hoverCss}\n{$compiledCss}\n</style>");
    }

    private function buildRule(string $selector, ?array $cfg, bool $isDark): string
    {
        if (! $cfg) {
            return '';
        }

        $s = $cfg['start'];
        $e = $cfg['end'];
        $t = $cfg['text'] ?: '#ffffff';

        if ($cfg['style'] === 'vivid_gradient') {
            return "{$selector} { background: linear-gradient(135deg, {$s} 0%, {$e} 100%) !important; background-color: {$s} !important; color: {$t} !important; border: none !important; }\n{$selector} * { color: {$t} !important; }";
        }

        if ($cfg['style'] === 'soft_gradient') {
            $bg = $isDark ? '#0f172a' : '#ffffff';
            $alphaA = $isDark ? '38' : '28';
            $alphaB = $isDark ? '26' : '18';

            return "{$selector} { background: linear-gradient(135deg, {$s}{$alphaA} 0%, {$e}{$alphaB} 100%) !important; background-color: {$bg} !important; border-top: 4px solid {$s} !important; border-left: 3px solid {$e} !important; }";
        }

        return "{$selector} { border-top: 4px solid {$s} !important; border-left: 3px solid {$e} !important; }";
    }
}
