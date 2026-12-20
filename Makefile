.PHONY: publish validate

publish:
	bash deploy/publish-plesk.sh

validate:
	PYTHONPATH=/home/tom/github/wellmanifest/project-ssot/src python3 -m project_ssot validate ssot/project.ssot.json
	python3 -m json.tool ssot/legal-policy.json >/dev/null
	python3 -m json.tool ssot/product-catalog.json >/dev/null
	python3 -m json.tool ssot/saas-offer.json >/dev/null
