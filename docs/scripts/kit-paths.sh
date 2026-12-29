# Shared paths for the docs kit. Source this file from the other scripts.
KIT="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
HOST="$(cd "${KIT}/.." && pwd)"
CONFIG="${DOCS_SITE_CONFIG:-${KIT}/docs-site.json}"

docs_site_value() {
	php -r '$c = json_decode(file_get_contents($argv[1]), true); echo $c[$argv[2]] ?? "";' "${CONFIG}" "$1"
}

CONTENT_ROOT="$(docs_site_value playgroundContentRoot)"
THEME_ROOT="$(docs_site_value playgroundThemeRoot)"
CONTENT_DIR="${HOST}/$(docs_site_value contentDir)"
THEME_DIR="${HOST}/$(docs_site_value themeDir)"
BLUEPRINT_DIR="${DOCS_BLUEPRINT_DIR:-${KIT}/blueprints}"
OUTPUT_DIR="${DOCS_SITE_OUTPUT:-${KIT}/output}"

# Print Playground mounts for every section content folder, one per line:
# host-path:playground-root
docs_site_section_mounts() {
	php -r '
		$config = json_decode(file_get_contents($argv[1]), true);
		$host = $argv[2];
		$sections = (isset($config["sections"]) && is_array($config["sections"])) ? $config["sections"] : array();
		if (!$sections) {
			$sections = array(array(
				"contentDir" => $config["contentDir"] ?? "docs/content",
				"playgroundRoot" => $config["playgroundContentRoot"] ?? "/docs/content",
			));
		}
		foreach ($sections as $section) {
			$dir = trim((string) ($section["contentDir"] ?? ""), "/");
			$root = rtrim((string) ($section["playgroundRoot"] ?? ("/" . $dir)), "/");
			if ($dir === "" || $root === "") {
				continue;
			}
			echo $host . "/" . $dir . ":" . $root . "\n";
		}
	' "${CONFIG}" "${HOST}"
}
