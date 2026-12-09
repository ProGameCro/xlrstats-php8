/*
 * Highcharts colors for the XLRstats "Command" theme
 */
(function () {
	if (!window.Highcharts) {
		return;
	}
	var text = '#c9d1dc', muted = '#8b96a8', grid = '#1d2531';
	Highcharts.setOptions({
		colors: ['#c4f03c', '#7be0ff', '#3ecf6e', '#e5534b', '#a371f7', '#2ec4b6', '#ff8c42', '#8b96a8'],
		credits: { enabled: false },
		chart: {
			backgroundColor: 'transparent',
			plotBorderColor: grid
		},
		title: { style: { color: '#e8edf3', fontSize: '15px', fontWeight: '600' } },
		subtitle: { style: { color: muted, fontSize: '12px' } },
		legend: {
			itemStyle: { color: text },
			itemHoverStyle: { color: '#ffffff' },
			itemHiddenStyle: { color: '#555e6d' }
		},
		xAxis: {
			gridLineColor: grid,
			lineColor: grid,
			tickColor: grid,
			labels: { style: { color: muted } },
			title: { style: { color: text } }
		},
		yAxis: {
			gridLineColor: grid,
			lineColor: grid,
			tickColor: grid,
			labels: { style: { color: muted } },
			title: { style: { color: text } }
		},
		tooltip: {
			backgroundColor: 'rgba(14, 17, 22, 0.92)',
			borderColor: grid,
			style: { color: text }
		},
		plotOptions: {
			pie: {
				borderColor: '#11161f',
				dataLabels: { color: text }
			}
		},
		credits: { style: { color: '#555e6d' } },
		navigation: {
			buttonOptions: { theme: { fill: '#1a2130' } }
		}
	});
})();
