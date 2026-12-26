<?php

namespace Database\Seeders;

use App\Models\EkinerjaWorkScope;
use Illuminate\Database\Seeder;

class EkinerjaWorkScopeSeeder extends Seeder
{
    public function run(): void
    {
        if (EkinerjaWorkScope::count() > 0) {
            return;
        }

        $defaults = [
            [
                'user_id' => null,
                'supervisor_rhk' => '1.a. Melakukan Pengelolaan Sistem DC dan Keamanan Informasi',
                'role_focus' => 'Orkestrasi Server Aplikasi (Kubernetes/Microservices) & Keamanan Layanan',
                'keywords' => 'Kubernetes Cluster, Pods & Nodes Health, CPU/Memory Limits (HPA), Rollout Deployment, ConfigMap/Secrets, TLS/SSL & API Hardening',
                'scope_description' => 'Fokus pada pengelolaan infrastruktur komputasi berbasis kontainer (Kubernetes), pemantauan status kesehatan pod/node, pengaturan alokasi resource CPU/RAM dan autoscaling, rilis pembaruan layanan microservices, serta penerapan keamanan konfigurasi dan sertifikat SSL/TLS pada lapisan aplikasi (bukan fisik ruang Data Center).',
                'is_selected' => true,
                'sort_order' => 1,
            ],
            [
                'user_id' => null,
                'supervisor_rhk' => '1.b. Melakukan Pengelolaan dan Monitoring Jaringan Komunikasi dan Pendukung Sistem',
                'role_focus' => 'Monitoring Trafik & Interkoneksi Antar-Microservices',
                'keywords' => 'Grafana & Prometheus, Ingress/Egress Traffic, Service Mesh, API Gateway Latency, HTTP Error Rate (4xx/5xx), Throughput & Beban Puncak',
                'scope_description' => 'Fokus pada pemantauan lalu lintas komunikasi data antar-layanan (inter-service traffic) dalam arsitektur microservices, analisis latensi dan waktu respons API saat beban operasional tinggi, evaluasi rute Ingress/API Gateway, serta penelusuran anomali komunikasi antar-service menggunakan dashboard observability (bukan instalasi kabel atau switch fisik).',
                'is_selected' => true,
                'sort_order' => 2,
            ],
        ];

        foreach ($defaults as $row) {
            EkinerjaWorkScope::create($row);
        }
    }
}
