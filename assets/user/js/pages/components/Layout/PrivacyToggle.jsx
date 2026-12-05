import React from "react";
import { Eye, EyeOff } from "lucide-react";
import { usePrivacy, setPrivate } from "@commonHooks/privacy";

// Hides every euro amount on the finance pages (see assets/common/js/hooks/privacy.js).
export function PrivacyToggle () {
	const hidden = usePrivacy();

	return <button
		type="button"
		onClick={() => setPrivate(!hidden)}
		aria-pressed={hidden}
		aria-label={hidden ? "Afficher les montants" : "Masquer les montants"}
		title={hidden ? "Afficher les montants" : "Masquer les montants"}
		className="inline-flex size-8 items-center justify-center rounded-md text-muted-foreground hover:bg-accent hover:text-accent-foreground"
	>
		{hidden ? <EyeOff className="size-4" /> : <Eye className="size-4" />}
	</button>
}
