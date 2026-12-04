import { Component, Input } from '@angular/core';
import {
  ApexAxisChartSeries,
  ApexChart,
  ApexDataLabels,
  ApexGrid,
  ApexPlotOptions,
  ApexTooltip,
  ApexXAxis,
  ApexYAxis,
  NgApexchartsModule,
} from 'ng-apexcharts';

/**
 * Gráfico de barras simple para el reporte analítico 9.4.
 *
 * Recibe categorías y valores ya calculados por la página; no conoce
 * métricas clínicas ni consulta datos.
 */
@Component({
  selector: 'app-analitica-bar-chart',
  imports: [NgApexchartsModule],
  host: { class: 'block' },
  template: `
    @if (categories.length === 0) {
      <p class="py-10 text-center text-sm text-gray-500 dark:text-gray-400">
        Sin datos para graficar.
      </p>
    } @else {
      <apx-chart
        [series]="series"
        [chart]="chart"
        [colors]="colors"
        [plotOptions]="plotOptions"
        [dataLabels]="dataLabels"
        [xaxis]="xaxis"
        [yaxis]="yaxis"
        [grid]="grid"
        [tooltip]="tooltip"
      ></apx-chart>
    }
  `,
})
export class AnaliticaBarChartComponent {
  @Input() categories: string[] = [];
  @Input() values: number[] = [];
  @Input() metricLabel = 'Métrica';
  @Input() currency = false;

  get series(): ApexAxisChartSeries {
    return [{ name: this.metricLabel, data: this.values }];
  }

  readonly chart: ApexChart = {
    type: 'bar',
    height: 300,
    fontFamily: 'Outfit, sans-serif',
    toolbar: { show: false },
    animations: { enabled: true, speed: 350 },
  };

  readonly colors = ['#671C61'];

  readonly plotOptions: ApexPlotOptions = {
    bar: {
      horizontal: false,
      columnWidth: '46%',
      borderRadius: 6,
      borderRadiusApplication: 'around',
    },
  };

  readonly dataLabels: ApexDataLabels = { enabled: false };

  get xaxis(): ApexXAxis {
    return {
      categories: this.categories,
      axisBorder: { show: false },
      axisTicks: { show: false },
      labels: {
        rotate: -30,
        rotateAlways: this.categories.length > 8,
        style: {
          colors: '#6b7280',
          fontSize: '11px',
          fontFamily: 'Outfit, sans-serif',
        },
      },
    };
  }

  readonly yaxis: ApexYAxis = {
    labels: {
      formatter: (value: number) => this.compact(value),
      style: { colors: '#6b7280', fontFamily: 'Outfit, sans-serif' },
    },
  };

  readonly grid: ApexGrid = {
    borderColor: '#e5e7eb',
    strokeDashArray: 4,
    yaxis: { lines: { show: true } },
    xaxis: { lines: { show: false } },
  };

  get tooltip(): ApexTooltip {
    return {
      y: {
        formatter: (value: number) => this.format(value),
      },
    };
  }

  private format(value: number): string {
    if (this.currency) {
      return new Intl.NumberFormat('es-BO', {
        style: 'currency',
        currency: 'BOB',
        maximumFractionDigits: 0,
      }).format(value);
    }

    return new Intl.NumberFormat('es-BO').format(value);
  }

  private compact(value: number): string {
    if (this.currency) {
      return new Intl.NumberFormat('es-BO', {
        notation: 'compact',
        maximumFractionDigits: 1,
      }).format(value);
    }

    return new Intl.NumberFormat('es-BO').format(value);
  }
}
