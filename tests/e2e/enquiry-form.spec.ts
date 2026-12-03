import type { Locator, Page, TestInfo } from '@playwright/test';

import { expect, test } from './fixtures/test';
import {
	clearCapturedMail,
	deleteE2eEnquiries,
	E2E_ENQUIRY_DOMAIN,
	getCapturedMail,
	getEnquiries,
	resetEnquiryRateLimit,
} from './helpers/enquiries';
import {
	createPost,
	deletePost,
	getOptions,
	getPermalink,
	setOptions,
	type OptionBackup,
} from './helpers/wp-cli';

/**
 * The live inbox, and the test inbox that all mail goes to outside
 * production. With a test inbox set the theme routes mail there, and the
 * mail-capture mu-plugin records it instead of sending it.
 */
const mailOptions = {
	jmc_business_email: 'enquiries@example.com',
	jmc_mail_test_to: 'test-inbox@example.com',
};

/**
 * Milliseconds to wait after the form's timing token is issued before
 * submitting without JavaScript. The server discards anything sent within
 * `JMC_ENQUIRY_MIN_SECONDS` (3) as automated; the view script waits the
 * same margin itself.
 */
const MIN_SUBMIT_DELAY = 3500;

/** The block's default anchor, which prefixes every field and notice ID. */
const FORM_ID = 'enquiry-form';

/** What the visitor is told, from `jmc_enquiry_status_messages()`. */
const SENT_MESSAGE = 'Your enquiry has been sent';

/** Error messages from `jmc_enquiry_error_messages()`, by field. */
const ERRORS = {
	name: 'Enter your name.',
	email: 'Enter an email address in the correct format, like name@example.com.',
	postcode: 'Enter a full UK postcode, like LS1 4AP, or leave it blank.',
	message: 'Enter a message describing the work you need.',
	consent:
		'Confirm you agree to us using your details to reply to your enquiry.',
};

type Enquiry = {
	name: string;
	email: string;
	phone: string;
	postcode: string;
	message: string;
};

/**
 * A valid enquiry with an email address unique to this test and project, so
 * it is never rejected as a duplicate and can be found and deleted.
 *
 * @param path     How the test submits it, such as `js`.
 * @param testInfo Running test.
 */
function newEnquiry( path: string, testInfo: TestInfo ): Enquiry {
	const id = `${ path }-${ testInfo.project.name }-${ Date.now() }`;

	return {
		name: 'E2E Enquirer',
		email: `${ id }@${ E2E_ENQUIRY_DOMAIN }`,
		phone: '0113 496 0000',
		// Stored normalised as `LS1 4AP`.
		postcode: 'ls14ap',
		message: `Please quote for a consumer unit upgrade (${ id }).`,
	};
}

/**
 * The enquiry form.
 *
 * @param page Page.
 */
const enquiryForm = ( page: Page ): Locator =>
	page.locator( 'form.jmc-enquiry-form__form' );

/**
 * The notice above the form, which shows the result and the error summary.
 *
 * @param page Page.
 */
const notice = ( page: Page ): Locator =>
	page.locator( `#${ FORM_ID }-notice` );

/**
 * Fill in every field and tick consent.
 *
 * @param form    Enquiry form.
 * @param enquiry Values to enter.
 */
async function fillEnquiry( form: Locator, enquiry: Enquiry ): Promise< void > {
	await form
		.getByRole( 'textbox', { name: 'Name', exact: true } )
		.fill( enquiry.name );
	await form
		.getByRole( 'textbox', { name: 'Email address' } )
		.fill( enquiry.email );
	await form
		.getByRole( 'textbox', { name: 'Phone number' } )
		.fill( enquiry.phone );
	await form
		.getByRole( 'textbox', { name: 'Postcode' } )
		.fill( enquiry.postcode );
	await form
		.getByRole( 'textbox', { name: 'Message' } )
		.fill( enquiry.message );
	await form.getByRole( 'checkbox' ).check();
}

/**
 * Check the enquiry was stored once, privately, as sent, with its cleaned
 * values, and that its notification went to the test inbox only.
 *
 * @param enquiry Values that were submitted.
 */
async function expectStoredAndMailed( enquiry: Enquiry ): Promise< void > {
	const stored = await getEnquiries( enquiry.email );

	expect( stored ).toHaveLength( 1 );
	expect( stored[ 0 ].postStatus ).toBe( 'private' );
	expect( stored[ 0 ].status ).toBe( 'sent' );
	expect( stored[ 0 ].values ).toMatchObject( {
		name: enquiry.name,
		email: enquiry.email,
		phone: enquiry.phone,
		postcode: 'LS1 4AP',
		message: enquiry.message,
		consent: '1',
	} );

	const mail = await getCapturedMail();

	expect( mail ).toHaveLength( 1 );
	expect( mail[ 0 ].to ).toBe( mailOptions.jmc_mail_test_to );
	expect( mail[ 0 ].subject ).toMatch(
		new RegExp( `^\\[Test\\] .*New enquiry from ${ enquiry.name }$` )
	);
	expect( mail[ 0 ].message ).toContain( enquiry.message );
	expect( mail[ 0 ].headers ).toContain(
		`Reply-To: "${ enquiry.name }" <${ enquiry.email }>`
	);
}

/**
 * Whether a URL is one of the theme's enquiry REST routes. Matches both
 * pretty (`/wp-json/jmc/v1/…`) and plain (`?rest_route=/jmc/v1/…`) URLs.
 *
 * @param url   Request URL.
 * @param route Route below the namespace, such as `/enquiries/token`.
 */
const isEnquiryRoute = ( url: string, route: string ): boolean =>
	new RegExp( `/jmc/v1${ route }(?:$|[?&#])` ).test(
		decodeURIComponent( url )
	);

test.describe( 'enquiry form', () => {
	let pageId: number | undefined;
	let pageUrl: string;
	let optionBackup: OptionBackup | undefined;

	test.beforeAll( async () => {
		optionBackup = await getOptions( Object.keys( mailOptions ) );
		await setOptions( mailOptions );
		await deleteE2eEnquiries();

		pageId = await createPost( {
			type: 'page',
			title: 'Enquiry form E2E',
			content: '<!-- wp:jmc/enquiry-form /-->',
		} );
		pageUrl = await getPermalink( pageId );
	} );

	// Every submission comes from the same address, so clear the hourly
	// limit; the suite would otherwise reach it across the five projects.
	test.beforeEach( async () => {
		await resetEnquiryRateLimit();
		await clearCapturedMail();
	} );

	test.afterEach( async () => {
		await deleteE2eEnquiries();
	} );

	// Restore only what setup read, so a failed setup never blanks the options.
	test.afterAll( async () => {
		await deleteE2eEnquiries();
		await clearCapturedMail();
		await resetEnquiryRateLimit();

		if ( pageId ) {
			await deletePost( pageId );
		}

		if ( optionBackup ) {
			await setOptions( optionBackup );
		}
	} );

	test( 'sends a valid enquiry and moves focus to the confirmation', async ( {
		page,
	}, testInfo ) => {
		const enquiry = newEnquiry( 'js', testInfo );

		await page.goto( pageUrl );

		const form = enquiryForm( page );

		await fillEnquiry( form, enquiry );

		const response = page.waitForResponse(
			( candidate ) =>
				candidate.request().method() === 'POST' &&
				isEnquiryRoute( candidate.url(), '/enquiries' )
		);

		await form.getByRole( 'button', { name: 'Send enquiry' } ).click();

		// The script holds the submission until a few seconds after the
		// token was issued, as the server drops faster ones as automated.
		const submitted = await response;

		expect( submitted.status() ).toBe( 200 );
		expect( await submitted.json() ).toMatchObject( { status: 'sent' } );

		await expect( notice( page ) ).toBeVisible();
		await expect( notice( page ) ).toHaveClass(
			/jmc-enquiry-form__notice--success/
		);
		await expect( notice( page ) ).toContainText( SENT_MESSAGE );
		await expect( notice( page ) ).toBeFocused();
		await expect( form ).toBeHidden();

		await expectStoredAndMailed( enquiry );
	} );

	test( 'shows the error summary and field errors for invalid details', async ( {
		page,
	} ) => {
		let posted = false;

		page.on( 'request', ( request ) => {
			if (
				request.method() === 'POST' &&
				isEnquiryRoute( request.url(), '/enquiries' )
			) {
				posted = true;
			}
		} );

		await page.goto( pageUrl );

		const form = enquiryForm( page );
		const email = form.getByRole( 'textbox', { name: 'Email address' } );

		// Name, message and consent left empty; email and postcode malformed.
		await email.fill( 'not-an-email' );
		await form.getByRole( 'textbox', { name: 'Postcode' } ).fill( 'NOPE' );
		await form.getByRole( 'button', { name: 'Send enquiry' } ).click();

		await expect( notice( page ) ).toBeVisible();
		await expect( notice( page ) ).toHaveClass(
			/jmc-enquiry-form__notice--error/
		);
		await expect( notice( page ) ).toBeFocused();
		await expect(
			notice( page ).locator( '.jmc-enquiry-form__notice-message' )
		).toHaveText( 'There is a problem' );

		// The summary lists every error in form order, each linking to its field.
		const summary = notice( page ).locator( '.jmc-enquiry-form__summary' );

		await expect( summary.getByRole( 'link' ) ).toHaveText(
			Object.values( ERRORS )
		);

		for ( const [ field, message ] of Object.entries( ERRORS ) ) {
			await expect(
				summary.getByRole( 'link', { name: message } )
			).toHaveAttribute( 'href', `#${ FORM_ID }-${ field }` );
			await expect(
				page.locator( `#${ FORM_ID }-${ field }-error` )
			).toHaveText( message );
			await expect(
				page.locator( `#${ FORM_ID }-${ field }` )
			).toHaveAttribute( 'aria-invalid', 'true' );
		}

		await expect(
			form.getByRole( 'textbox', { name: 'Phone number' } )
		).not.toHaveAttribute( 'aria-invalid' );
		await expect(
			page.locator( `#${ FORM_ID }-phone-error` )
		).toBeHidden();

		// A summary link moves focus to its field.
		await summary.getByRole( 'link', { name: ERRORS.email } ).click();
		await expect( email ).toBeFocused();

		expect( posted ).toBe( false );
		expect( await getCapturedMail() ).toEqual( [] );
	} );

	test( 'fetches a fresh token before submitting a form from a cached page', async ( {
		page,
	}, testInfo ) => {
		const enquiry = newEnquiry( 'cached', testInfo );
		const staleNonce = '0000000000';
		const staleStarted = `1.${ '0'.repeat( 64 ) }`;

		let servedStale = false;

		// Serve the page with the nonce and timing token a page cache would
		// have kept from long ago; neither would be accepted.
		await page.route(
			( url ) => url.href === pageUrl,
			async ( route ) => {
				const response = await route.fetch();
				const html = await response.text();
				const cached = html
					.replace(
						/(name="jmc_enquiry_nonce" value=")[^"]*"/,
						`$1${ staleNonce }"`
					)
					.replace(
						/(name="jmc_enquiry_started" value=")[^"]*"/,
						`$1${ staleStarted }"`
					);

				servedStale =
					cached.includes( `value="${ staleNonce }"` ) &&
					cached.includes( `value="${ staleStarted }"` );

				await route.fulfill( { response, body: cached } );
			}
		);

		const tokenResponse = page.waitForResponse(
			( candidate ) =>
				candidate.request().method() === 'GET' &&
				isEnquiryRoute( candidate.url(), '/enquiries/token' )
		);

		await page.goto( pageUrl );

		expect( servedStale ).toBe( true );

		const token = await tokenResponse;

		expect( token.status() ).toBe( 200 );
		expect( token.headers()[ 'cache-control' ] ).toContain( 'no-store' );

		const fresh = ( await token.json() ) as {
			nonce: string;
			started: string;
		};

		expect( fresh.nonce ).not.toBe( staleNonce );
		expect( fresh.started ).toMatch( /^\d+\.[a-f0-9]{64}$/ );

		const form = enquiryForm( page );

		await expect(
			form.locator( 'input[name="jmc_enquiry_nonce"]' )
		).toHaveValue( fresh.nonce );
		await expect(
			form.locator( 'input[name="jmc_enquiry_started"]' )
		).toHaveValue( fresh.started );

		await fillEnquiry( form, enquiry );

		const request = page.waitForRequest(
			( candidate ) =>
				candidate.method() === 'POST' &&
				isEnquiryRoute( candidate.url(), '/enquiries' )
		);

		await form.getByRole( 'button', { name: 'Send enquiry' } ).click();

		const body = ( await request ).postData() ?? '';

		expect( body ).toContain( fresh.nonce );
		expect( body ).toContain( fresh.started );
		expect( body ).not.toContain( staleStarted );

		await expect( notice( page ) ).toContainText( SENT_MESSAGE, {
			timeout: 15_000,
		} );

		await expectStoredAndMailed( enquiry );
	} );

	test.describe( 'without JavaScript', () => {
		test.use( { javaScriptEnabled: false } );

		test( 'posts to admin-post.php and redirects back with the result', async ( {
			page,
		}, testInfo ) => {
			const enquiry = newEnquiry( 'nojs', testInfo );

			await page.goto( pageUrl );

			const renderedAt = Date.now();
			const form = enquiryForm( page );

			await expect( form ).toHaveAttribute(
				'action',
				/\/wp-admin\/admin-post\.php$/
			);

			await fillEnquiry( form, enquiry );

			// Without the view script nothing holds the submission back, so
			// wait out the server's minimum time since the form was rendered.
			await page.waitForTimeout(
				Math.max( 0, MIN_SUBMIT_DELAY - ( Date.now() - renderedAt ) )
			);

			await form.getByRole( 'button', { name: 'Send enquiry' } ).click();
			await page.waitForURL( /[?&]jmc_enquiry_result=sent(?:#|$)/ );

			const url = new URL( page.url() );

			expect( url.hash ).toBe( `#${ FORM_ID }-notice` );

			await expect( notice( page ) ).toBeVisible();
			await expect( notice( page ) ).toHaveClass(
				/jmc-enquiry-form__notice--success/
			);
			await expect( notice( page ) ).toContainText( SENT_MESSAGE );
			await expect( enquiryForm( page ) ).toHaveCount( 0 );

			await expectStoredAndMailed( enquiry );
		} );
	} );
} );
