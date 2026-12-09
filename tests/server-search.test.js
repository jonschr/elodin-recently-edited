const test = require('node:test');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const vm = require('node:vm');
const source = fs.readFileSync(require('node:path').join(__dirname, '../assets/js/admin-bar.js'), 'utf8');
const functions = source.slice(source.indexOf('\tfunction setServerSearchStatus('), source.indexOf('\tfunction filterMenuItems('));

function harness() {
	const timers = new Map(), requests = [], statuses = [];
	let timerId = 0;
	const context = vm.createContext({
		virtualRows: [{ id: 'post:1', html: 'local', searchText: 'local' }],
		virtualFilteredRows: [], virtualSelectedId: 'post:1',
		serverSearchKey: '', serverSearchSequence: 0, serverSearchTimer: null,
		serverSearchRequest: null, serverSearchPending: false,
		ElodinRecentlyEdited: { searchRestUrl: '/search', restNonce: 'nonce' },
		window: {
			setTimeout: callback => { timers.set(++timerId, callback); return timerId; },
			clearTimeout: id => timers.delete(id),
		},
		group: 'all',
		getActiveGroup: () => context.group,
		normalizeSearchText: value => String(value || '').toLowerCase().trim(),
		normalizeVirtualRecord: row => ({ ...row }),
		sortVirtualRows() {}, rebuildVirtualFilter() {}, selectFirstVisibleRow() {},
		statuses,
		$: { ajax: options => {
			const callbacks = {};
			const request = {
				options, aborted: false,
				done(fn) { callbacks.done = fn; return this; },
				fail(fn) { callbacks.fail = fn; return this; },
				always(fn) { callbacks.always = fn; return this; },
				abort() { this.aborted = true; callbacks.fail?.({}, 'abort'); callbacks.always?.(); },
				resolve(value) { callbacks.done(value); callbacks.always(); },
				reject() { callbacks.fail({}, 'error'); callbacks.always(); },
			};
			requests.push(request);
			return request;
		} },
	});
	vm.runInContext(functions + '\nsetServerSearchStatus = message => statuses.push(message);', context);
	return {
		context, requests, statuses,
		search(query, group = 'all') { context.group = group; context.scheduleServerSearch({}, query); },
		flush() { const pending = [...timers.values()]; timers.clear(); pending.forEach(fn => fn()); },
	};
}

test('debounces queries, scopes requests, deduplicates, and clears temporary rows', () => {
	const h = harness();
	h.search('ol'); h.search('older', 'post');
	assert.equal(h.requests.length, 0);
	h.flush();
	assert.equal(h.requests.length, 1);
	assert.equal(h.requests[0].options.data.q, 'older');
	assert.equal(h.requests[0].options.data.post_type, 'post');
	let nonce;
	h.requests[0].options.beforeSend({ setRequestHeader(name, value) { nonce = [name, value]; } });
	assert.deepEqual(nonce, ['X-WP-Nonce', 'nonce']);
	h.requests[0].resolve({ rows: [{ id: 'post:1', html: 'duplicate' }, { id: 'post:900', html: 'older' }], hasMore: true });
	assert.equal(h.context.virtualRows.length, 2);
	assert.equal(h.context.virtualRows[1].searchOnly, true);
	assert.match(h.statuses.at(-1), /Refine/);
	h.search('older', 'post'); h.flush();
	assert.equal(h.requests.length, 1, 'same query should not refetch');
	h.search(''); h.flush();
	assert.equal(h.context.virtualRows.length, 1);
	assert.equal(h.requests.length, 1);
	assert.equal(h.context.serverSearchPending, false);
});

test('aborts requests and rejects late responses after query or type changes', () => {
	const h = harness();
	h.search('old'); h.flush();
	const old = h.requests[0];
	h.search('new', 'page');
	assert.equal(old.aborted, true);
	h.flush();
	old.resolve({ rows: [{ id: 'post:900', html: 'stale' }] });
	assert.equal(h.context.virtualRows.length, 1);
	assert.equal(h.context.serverSearchRequest, h.requests[1]);
	h.requests[1].resolve({ rows: [{ id: 'post:901', html: 'new' }] });
	assert.equal(h.context.virtualRows[1].id, 'post:901');
	h.search('other', 'media'); h.flush();
	assert.equal(h.requests.length, 2);
	assert.equal(h.context.virtualRows.length, 1);
	h.search('other', 'gravity_forms'); h.flush();
	assert.equal(h.requests.length, 2);
});

test('failure preserves local rows and tells the user older content was not searched', () => {
	const h = harness();
	h.search('x'); h.flush();
	h.search('x'.repeat(101)); h.flush();
	assert.equal(h.requests.length, 0);
	h.search('older'); h.flush();
	h.requests[0].reject();
	assert.equal(h.context.virtualRows.length, 1);
	assert.equal(h.context.serverSearchPending, false);
	assert.match(h.statuses.at(-1), /Unable to search/);
});


test('search can supply results to an empty local index and discard them on clear', () => {
	const h = harness();
	h.context.virtualRows = [];
	h.search('older'); h.flush();
	h.requests[0].resolve({ rows: [{ id: 'post:900', html: 'older' }] });
	assert.equal(h.context.virtualRows.length, 1);
	h.search('');
	assert.equal(h.context.virtualRows.length, 0);
});
