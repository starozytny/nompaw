import React from 'react';

import { ratioColor } from "@userPages/Budget/Goals/goals";

const R = 30;
const C = 2 * Math.PI * R;

// Ring = share of the monthly target reached; a thinner inner arc shows the overshoot beyond 100 % (capped at +100 %).
export function GoalRing ({ ratio }) {
	const color = ratioColor(ratio);
	const done = ratio === null ? 0 : Math.max(0, Math.min(ratio, 1));
	const over = ratio === null ? 0 : Math.max(0, Math.min(ratio - 1, 1));

	return <svg viewBox="0 0 80 80" className="size-20" aria-hidden="true">
		<circle cx="40" cy="40" r={R} fill="none" stroke="var(--muted)" strokeWidth="8" />
		<circle cx="40" cy="40" r={R} fill="none" stroke={color} strokeWidth="8" strokeLinecap="round"
				strokeDasharray={`${done * C} ${C}`} transform="rotate(-90 40 40)" />
		{over > 0 && <circle cx="40" cy="40" r={R - 8} fill="none" stroke="var(--foreground)" strokeWidth="3" strokeLinecap="round"
							 strokeDasharray={`${over * (C - 50)} ${C}`} transform="rotate(-90 40 40)" />}
		<text x="40" y="44" textAnchor="middle" fontSize="13" fontWeight="600" fill="currentColor">
			{ratio === null ? "–" : `${Math.round(ratio * 100)}%`}
		</text>
	</svg>
}
