/* Chart look shared by all themes (the Dark theme has its own copy with dark colors) */
if (window.Highcharts) {
	Highcharts.setOptions({
		colors: ['#f5a711', '#4fb3ff', '#3ecf6e', '#e5534b', '#a371f7', '#2ec4b6', '#ff8c42', '#8b96a8'],
		title: { style: { fontSize: '15px', fontWeight: '600' } },
		subtitle: { style: { fontSize: '12px' } },
		credits: { enabled: false }
	});
}
