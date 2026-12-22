/*
 * Entry point, loaded on every page through importmap('app') in templates/base.html.twig.
 * The checklist only starts on a device page, which marks its <main> with data-checklist.
 */
import './styles/app.css';
import { initChecklist } from './checklist/page.js';

const checklistRoot = document.querySelector('[data-checklist]');
if (checklistRoot) {
    initChecklist(checklistRoot);
}
