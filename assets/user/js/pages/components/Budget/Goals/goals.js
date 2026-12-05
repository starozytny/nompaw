import moment from "moment";

const MONTHS = ['Janvier', 'Février', 'Mars', 'Avril', 'Mai', 'Juin', 'Juillet', 'Août', 'Septembre', 'Octobre', 'Novembre', 'Décembre'];
export const monthName = (i) => MONTHS[i];

/**
 * How month `i` (0-11) of `year` went for a savings goal: what was saved vs the monthly pace
 * needed to hit the goal by its date (remaining at the start of the month / months left, deadline month included).
 * `ratio` is null for months still to come.
 */
export function monthStatus (sa, year, i, today = moment()) {
	const net = sa.netByMonth[i];
	const balanceEnd = sa.totalByMonth[i] - sa.usedByMonth[i];
	const remaining = Math.max(0, sa.goal - (balanceEnd - net));
	const start = moment({ year, month: i, day: 1 });
	const monthsLeft = Math.max(1, Math.ceil(moment(sa.goalDate).diff(start, 'months', true)));
	const target = remaining / monthsLeft;
	const future = start.isAfter(today, 'month');

	let ratio = null;
	if (!future) ratio = target > 0 ? net / target : (net >= 0 ? 1 : 0); // nothing left to save: any non-negative month counts as done

	return { net, balanceEnd, remaining, monthsLeft, target, ratio, future };
}

// <60 % red, 60-99 % muted, >=100 % green (same thresholds as the monthly goal rings of the reference app).
export function ratioColor (ratio) {
	if (ratio === null) return 'var(--muted-foreground)';
	if (ratio < 0.6) return 'var(--status-critical)';
	return ratio >= 1 ? 'var(--status-good)' : 'var(--muted-foreground)';
}
