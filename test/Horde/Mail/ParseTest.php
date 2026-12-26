<?php
/**
 * @author     Michael Slusarz <slusarz@horde.org>
 * @license    http://www.horde.org/licenses/bsd BSD
 * @category   Horde
 * @package    Mail
 * @subpackage UnitTests
 */

class Horde_Mail_ParseTest extends \PHPUnit\Framework\TestCase
{
    private $rfc822;

    public function setUp(): void
    {
        parent::setUp();
        $this->rfc822 = new Horde_Mail_Rfc822();
    }

    /* Test case for PEAR Mail:: bug #13659 */
    public function testParseBug13659()
    {
        $address = '"Test Student" <test@mydomain.com> (test)';

        $result = $this->rfc822->parseAddressList($address, array(
           'default_domain' => 'anydomain.com'
        ));

        $this->assertTrue($result instanceof Horde_Mail_Rfc822_List);

        $ob = $result[0];

        $this->assertTrue($ob instanceof Horde_Mail_Rfc822_Address);
        $this->assertEquals(
            'Test Student',
            $ob->personal
        );
        $this->assertEquals(
            'test',
            $ob->mailbox
        );
        $this->assertEquals(
            'mydomain.com',
            $ob->host
        );
        $this->assertIsArray(
            $ob->comment
        );
        $this->assertEquals(
            1,
            count($ob->comment)
        );
        $this->assertEquals(
            'test',
            $ob->comment[0]
        );
    }

    /**
     * Test case for PEAR Mail:: bug #9137
     *
     * @dataProvider parseBug9137Provider
     * */
    public function testParseBug9137($name, $email)
    {
        /* Throws Exception on error. */
        $this->rfc822->parseAddressList(
            '"' . addslashes($name) . '" <' . $email . '>'
        );
    }

    public function parseBug9137Provider()
    {
        return array(
            array('John Doe', 'test@example.com'),
            array('John Doe\\', 'test@example.com'),
            array('John "Doe', 'test@example.com'),
            array('John "Doe\\', 'test@example.com')
        );
    }

    /**
     * Test case for PEAR Mail:: bug #9137, take 2
     *
     * @dataProvider parseBug9137Take2Provider
     */
    public function testParseBug9137Take2($raw, $fail)
    {
        try {
            $this->rfc822->parseAddressList($raw, array(
                'validate' => true
            ));
            if ($fail) {
                $this->fail('An expected exception was not raised.');
            }
        } catch (Horde_Mail_Exception $e) {
            if (!$fail) {
                $this->fail('An unexpected exception was raised.');
            }
        }
    }

    public function parseBug9137Take2Provider()
    {
        return array(
            array('"John Doe" <test@example.com>', false),
            array('"John Doe' . chr(92) . '" <test@example.com>', true),
            array('"John Doe' . chr(92) . chr(92) . '" <test@example.com>', false),
            array('"John Doe' . chr(92) . chr(92) . chr(92) . '" <test@example.com>', true),
            array('"John Doe' . chr(92) . chr(92) . chr(92) . chr(92) . '" <test@example.com>', false),
            array('"John Doe <test@example.com>', true)
        );
    }

    public function testGeneralParsing()
    {
        /* A simple, bare address. */
        $address = 'user@example.com';
        $result = $this->rfc822->parseAddressList($address, array(
            'default_domain' => null
        ));

        $this->assertTrue($result instanceof Horde_Mail_Rfc822_List);
        $this->assertTrue($result[0] instanceof Horde_Mail_Rfc822_Address);
        $this->assertEquals($result[0]->personal, '');
        $this->assertIsArray($result[0]->comment);
        $this->assertEquals($result[0]->comment, array());
        $this->assertEquals($result[0]->mailbox, 'user');
        $this->assertEquals($result[0]->host, 'example.com');

        /* Address groups. */
        $address = 'My Group: "Richard" <richard@example.com> (A comment), ted@example.com (Ted Bloggs), Barney;';
        $result = $this->rfc822->parseAddressList($address, array(
            'default_domain' => null
        ));

        $this->assertTrue($result instanceof Horde_Mail_Rfc822_List);
        $this->assertTrue($result[0] instanceof Horde_Mail_Rfc822_Group);
        $this->assertEquals($result[0]->groupname, 'My Group');
        $this->assertTrue($result[0]->addresses instanceof Horde_Mail_Rfc822_GroupList);
        $this->assertEquals(0, $result[0]->addresses->groupCount());

        $this->assertIsObject($result[0]->addresses[0]);
        $this->assertEquals($result[0]->addresses[0]->personal, 'Richard');
        $this->assertIsArray($result[0]->addresses[0]->comment);
        $this->assertEquals($result[0]->addresses[0]->comment[0], 'A comment');
        $this->assertEquals($result[0]->addresses[0]->mailbox, 'richard');
        $this->assertEquals($result[0]->addresses[0]->host, 'example.com');

        $this->assertIsObject($result[0]->addresses[1]);
        $this->assertEquals($result[0]->addresses[1]->personal, '');
        $this->assertIsArray($result[0]->addresses[1]->comment);
        $this->assertEquals($result[0]->addresses[1]->comment[0], 'Ted Bloggs');
        $this->assertEquals($result[0]->addresses[1]->mailbox, 'ted');
        $this->assertEquals($result[0]->addresses[1]->host, 'example.com');

        $this->assertIsObject($result[0]->addresses[2]);
        $this->assertEquals($result[0]->addresses[2]->personal, '');
        $this->assertIsArray($result[0]->addresses[2]->comment);
        $this->assertEquals($result[0]->addresses[2]->comment, array());
        $this->assertEquals($result[0]->addresses[2]->mailbox, 'Barney');
        $this->assertEmpty($result[0]->addresses[2]->host);

        /* A valid address with spaces in the local part. */
        $address = '<"Jon Parise"@php.net>';
        $result = $this->rfc822->parseAddressList($address, array(
            'default_domain' => null
        ));

        $this->assertTrue($result instanceof Horde_Mail_Rfc822_List);
        $this->assertTrue($result[0] instanceof Horde_Mail_Rfc822_Address);
        $this->assertEquals($result[0]->personal, '');
        $this->assertIsArray($result[0]->comment);
        $this->assertEquals($result[0]->comment, array());
        $this->assertEquals($result[0]->mailbox, 'Jon Parise');
        $this->assertEquals($result[0]->host, 'php.net');

        /* An invalid address with spaces in the local part. */
        $address = '<Jon Parise@php.net>';
        try {
            $this->rfc822->parseAddressList($address, array(
                'validate' => true
            ));
            $this->fail('An expected exception was not raised.');
        } catch (Horde_Mail_Exception $e) {}

        /* A valid address with an uncommon TLD. */
        $address = 'jon@host.longtld';
        try {
            $this->rfc822->parseAddressList($address, array(
                'validate' => true
            ));
        } catch (Horde_Mail_Exception $e) {
            $this->fail('An unexpected exception was raised.');
        }
    }

    public function testValidateQuotedString()
    {
        $address_string = '"Joe Doe \(from Somewhere\)" <doe@example.com>, postmaster@example.com, root';

        $res = $this->rfc822->parseAddressList($address_string, array(
            'default_domain' => 'example.com'
        ));
        $this->assertTrue($res instanceof Horde_Mail_Rfc822_List);
        $this->assertEquals(count($res), 3);
    }

    public function testBug9525()
    {
        try {
            $ob = $this->rfc822->parseAddressList(
                'ß <test@example.com>',
                array(
                    'default_domain' => 'example.com',
                    'validate' => true
                )
            );

            $this->fail('Expecting Exception.');
        } catch (Horde_Mail_Exception $e) {}

        /* This technically shouldn't validate, but the parser is very liberal
         * about accepting characters within quotes. */
        $ob = $this->rfc822->parseAddressList(
            '"ß" <test@example.com>',
            array(
                'default_domain' => 'example.com'
            )
        );
    }

    public function testBug10534()
    {
        $ob = $this->rfc822->parseAddressList('');

        $this->assertEquals(
            0,
            count($ob)
        );
    }

    public function testNoValidation()
    {
        $ob = $this->rfc822->parseAddressList(
            '"ß" <test@example.com>',
            array(
                'default_domain' => 'example.com'
            )
        );

        $this->assertEquals(
            'ß',
            $ob[0]->personal
        );

        $ob = $this->rfc822->parseAddressList(
            'ß ß <test@example.com>',
            array(
                'default_domain' => 'example.com'
            )
        );

        $this->assertEquals(
            'ß ß',
            $ob[0]->personal
        );
    }

    public function testLimit()
    {
        $email = array_fill(0, 10, 'A <foo@example.com>');

        $ob = $this->rfc822->parseAddressList(
            implode(', ', $email),
            array(
                'limit' => 5
            )
        );

        $this->assertEquals(
            5,
            count($ob)
        );
    }

    public function testMissingMailboxInNonValidateMode()
    {
        $email = 'A <example.com>';

        $ob = $this->rfc822->parseAddressList($email);

        /* This can't work even in non-validate mode; since there is no hope
         * that something like encoding will fix in the future. */
        $this->assertEquals(
            0,
            count($ob)
        );
    }

    public function testMissingAddressWhenParsingGroupInNonValidateMode()
    {
        $email = 'Group: foo@example.com, A;';

        $ob = $this->rfc822->parseAddressList($email);

        $this->assertEquals(
            2,
            count($ob[0]->addresses)
        );
    }

    public function testParseGroupWhenNotValidating()
    {
        $email = 'Group: foo@example.com, foo2@example.com;';

        $ob = $this->rfc822->parseAddressList($email);

        $this->assertEquals(
            2,
            count($ob[0]->addresses)
        );
    }

    public function testParsingIpv6AddressAsDomain()
    {
        $ob = $this->rfc822->parseAddressList(
            'Bob <a@example.com>, b@[IPv6:2001:db8::1], c@[IPv6:2001:db8::1] <c@example.com>'
        );

        $this->assertEquals(
            array('a@example.com', 'b@[ipv6:2001:db8::1]', 'c@example.com'),
            $ob->bare_addresses
        );
    }

    public function testParsingAddressLiteral()
    {
        $ob = $this->rfc822->parseAddressList(
            'Bob <a@[192.0.2.1]>, b@[IPv6:2001:db8::1]',
            array('validate' => true)
        );

        $this->assertEquals('[192.0.2.1]', $ob[0]->host);
        $this->assertEquals(
            'Bob <a@[192.0.2.1]>, b@[ipv6:2001:db8::1]',
            $ob->writeAddress()
        );
    }

    /**
     * @dataProvider invalidAddressLiteralProvider
     */
    public function testParsingInvalidAddressLiteral($literal)
    {
        $list = '<a@' . $literal . '>, b@example.com';

        $this->assertEquals(
            array('a', 'b@example.com'),
            $this->rfc822->parseAddressList($list)->bare_addresses
        );

        $this->expectException(Horde_Mail_Exception::class);
        $this->rfc822->parseAddressList($list, array('validate' => true));
    }

    public function invalidAddressLiteralProvider()
    {
        return array(
            array('[example.com]'),
            array("[192.0.2.1\r\nX-Test: 1]"),
            array('[192.0.2.1, c@example.com]'),
            array('[192.0.2]')
        );
    }

    public function testLargeParse()
    {
        $email = array_fill(0, 1000, 'A <foo@example.com>, "A B" <foo@example.com>, foo@example.com, Group: A <foo@example.com>;, Group2: "A B" <foo@example.com>;');

        $ob = $this->rfc822->parseAddressList(implode(', ', $email));

        $this->assertEquals(
            5000,
            count($ob)
        );
    }

    public function testArrayAccess()
    {
        $ob = $this->rfc822->parseAddressList(
            'A <test@example.com>',
            array(
                'default_domain' => 'example.com'
            )
        );

        $this->assertEquals(
            'A',
            $ob[0]->personal
        );

        $this->assertEquals(
            'example.com',
            $ob[0]->host
        );

        $this->assertTrue(
            isset($ob[0]->mailbox)
        );

        $this->assertFalse(
            isset($ob[0]->bar)
        );
    }

    public function testEmailInDisplayPart()
    {
        $ob = $this->rfc822->parseAddressList(
            'Foo Bar <foobar@example.com>, "bad_email@example.com, Baz" <baz@example.com>, "Qux" <qux@example.com>'
        );

        $this->assertEquals(
            3,
            count($ob)
        );
    }

    public function testValidation()
    {
        $ob = $this->rfc822->parseAddressList(
            '"Tek-Diária - Newsletter" <foo@example.com>'
        );

        $this->assertEquals(
            1,
            count($ob)
        );
    }

    /**
     * @dataProvider utf8CharactersInAddressProvider
     */
    public function testUtf8CharactersInAddress($address, $valid_eai)
    {
        $ob = $this->rfc822->parseAddressList($address);

        $this->assertEquals(
            1,
            count($ob)
        );

        try {
            $this->rfc822->parseAddressList($address, array(
                'validate' => true
            ));
            $this->fail('Expected Exception.');
        } catch (Horde_Mail_Exception $e) {}

        try {
            $this->rfc822->parseAddressList($address, array(
                'validate' => 'eai'
            ));
            if (!$valid_eai) {
                $this->fail('Expected Exception.');
            }
        } catch (Horde_Mail_Exception $e) {
            if ($valid_eai) {
                $this->fail('Not expecting Exception.');
            }
        }
    }

    public function utf8CharactersInAddressProvider()
    {
        return array(
            array('fooççç@example.com', true),
            array('Jøran Øygårdvær <jøran@example.com>', true),
            array('foo@üexample.com', true),
            array('foo"ççç@example.com', false),
            array('Jøran Øygårdvær <jør[an@example.com>', false),
            array('f\10oo@üexample.com', false)
        );
    }

    public function testParsingNonValidateAddressWithBareAddressAtFront()
    {
        $address = 'test@example.com, Foo <test2@example.com>';

        $ob = $this->rfc822->parseAddressList($address);

        $this->assertEquals(
            2,
            count($ob)
        );

        $this->assertEquals(
            'example.com',
            $ob[0]->host
        );
    }

    public function testParsingIDNHost()
    {
        $email = 'Aäb <test@üexample.com>';

        $ob = $this->rfc822->parseAddressList($email);

        $this->assertEquals(
            1,
            count($ob)
        );
        $this->assertEquals(
            'üexample.com',
            $ob[0]->host
        );

        try {
            $this->rfc822->parseAddressList($email, array(
                'validate' => true
            ));
            $this->fail('Expected Exception');
        } catch (Exception $e) {}
    }

    /**
     * RFC 5322 disallows ':' in an unquoted phrase, but mailers like
     * AlumnForce/Swift produce From headers such as
     *   "CONNECT : Le réseau ... <addr@host>"
     * In non-strict mode the parser must recover and still return the address.
     */
    public function testParsingUnencodedColonInDisplayName()
    {
        $ob = $this->rfc822->parseAddressList(
            'ACME : The professional network <contact@example.com>'
        );

        $this->assertEquals(1, count($ob));
        $this->assertEquals('contact@example.com', $ob[0]->bare_address);
        $this->assertEquals(
            'ACME : The professional network',
            $ob[0]->personal
        );
    }

    public function testParsingUnencodedColonInDisplayNameFollowedByAddress()
    {
        $ob = $this->rfc822->parseAddressList(
            'ACME : The professional network <a@b.com>, c@d.com'
        );

        $this->assertEquals(2, count($ob));
        $this->assertEquals('a@b.com', $ob[0]->bare_address);
        $this->assertEquals(
            'ACME : The professional network',
            $ob[0]->personal
        );
        $this->assertEquals('c@d.com', $ob[1]->bare_address);
    }

    public function testParsingUnencodedColonInDisplayNameStrictThrows()
    {
        $this->expectException('Horde_Mail_Exception');
        $this->rfc822->parseAddressList(
            'ACME : The professional network <contact@example.com>',
            array('validate' => true)
        );
    }

    public function testParsingUnencodedColonWithoutAngleBracketDropsAddress()
    {
        $ob = $this->rfc822->parseAddressList('Foo: bar');

        $this->assertEquals(0, count($ob));
    }

    /**
     * @dataProvider displayNameProvider
     */
    public function testParsingDisplayName($email, $expected)
    {
        $result = array();
        foreach ($this->rfc822->parseAddressList($email) as $ob) {
            $result[$ob->bare_address] = $ob->personal;
        }

        $this->assertSame($expected, $result);
    }

    public function displayNameProvider()
    {
        return array(
            array(
                'ACME: Le réseau <a@example.com>, b@example.com',
                array('a@example.com' => 'ACME: Le réseau', 'b@example.com' => null)
            ),
            array(
                'b@example.com, Re: ACME:News <a@example.com>',
                array('b@example.com' => null, 'a@example.com' => 'Re: ACME:News')
            ),
            array(
                ': ACME <a@example.com>',
                array('a@example.com' => ': ACME')
            ),
            array(
                'ACME: "Smith, J; < 2" <a@example.com>',
                array('a@example.com' => 'ACME: "Smith, J; < 2"')
            ),
            array(
                'ACME: .NET (News, Tips) <a@example.com>',
                array('a@example.com' => 'ACME: .NET (News, Tips)')
            ),
            array(
                'ACME: "Smith \"J\"; < 2" <a@example.com>',
                array('a@example.com' => 'ACME: "Smith \"J\"; < 2"')
            ),
            array(
                'ACME: "News <c@example.com>" <a@example.com>',
                array('a@example.com' => 'ACME: "News <c@example.com>"')
            ),
            array(
                'ACME: 27" TVs :( <a@example.com>, "Smith, J" :) <b@example.com>',
                array('a@example.com' => 'ACME: 27" TVs :(', 'b@example.com' => 'Smith, J :)')
            ),
            array(
                'ACME: the "big one <a@example.com>, "Bob" <b@example.com>',
                array('a@example.com' => 'ACME: the "big one', 'b@example.com' => 'Bob')
            ),
            array(
                'ACME: 27 " TVs <a@example.com>, 32 " TVs <b@example.com>',
                array('b@example.com' => 'ACME: 27 " TVs <a@example.com>, 32 " TVs')
            ),
            array(
                'ACME @home: 27 " TVs <a@example.com>, 32 " TVs <b@example.com>',
                array('a@example.com' => 'ACME @home: 27 " TVs', 'b@example.com' => '32 " TVs')
            ),
            array(
                'ACME @home: 27"-TVs <a@example.com>, 32" TVs <b@example.com>',
                array('a@example.com' => 'ACME @home: 27"-TVs', 'b@example.com' => '32" TVs')
            ),
            array(
                'ACME: "Smith, J" @home <a@example.com>',
                array('a@example.com' => 'ACME: "Smith, J" @home')
            ),
            array(
                'Boss "<, y" <a@example.com> "<c@example.com>',
                array('a@example.com' => 'y"')
            ),
            array(
                '(Bob) a@example.com, b@example.com',
                array('a@example.com' => null, 'b@example.com' => null)
            ),
            array(
                '(Bob <c@example.com )a@example.com',
                array('a@example.com' => null)
            ),
            array(
                '"田中, 太郎"様 <a@example.com>',
                array('a@example.com' => '田中, 太郎様')
            ),
            array(
                '" Smith, J" (was <c@example.com>): News <a@example.com>',
                array('a@example.com' => 'Smith, J: News')
            ),
            array(
                '"Smith, J" (Sales, EMEA (DE)) [ACME] <a@example.com>',
                array('a@example.com' => 'Smith, J [ACME]')
            ),
            array(
                'b@example.com "Smith, J" <a@example.com>',
                array('b@example.com' => null, 'a@example.com' => 'Smith, J')
            ),
            array(
                'ACME:"Smith, J" <a@example.com>',
                array('a@example.com' => 'ACME:"Smith, J"')
            ),
            array(
                '"Dr." Özil <a@example.com>',
                array('a@example.com' => 'Dr. Özil')
            ),
            array(
                'ACME: News <a@example.com>, "Foo; Bar" <b@example.com>',
                array('a@example.com' => 'ACME: News', 'b@example.com' => 'Foo; Bar')
            ),
            array(
                'b@example.com,"Smith, J": News <a@example.com>',
                array('b@example.com' => null, 'a@example.com' => 'Smith, J: News')
            ),
            array(
                'News "<c@example.com>" <a@example.com>',
                array('a@example.com' => 'News "<c@example.com>"')
            ),
            array(
                'Tips "c@example.com, News" <a@example.com>',
                array('a@example.com' => 'Tips "c@example.com, News"')
            ),
            array(
                'News (was (now) <c@example.com>) <a@example.com>',
                array('a@example.com' => 'News (was (now) <c@example.com>)')
            ),
            array(
                'ACME: News (was <c@example.com>) <a@example.com>',
                array('a@example.com' => 'ACME: News (was <c@example.com>)')
            ),
            array(
                'a@example.com (was <c@example.com>), b@example.com',
                array('a@example.com' => null, 'b@example.com' => null)
            ),
            array(
                'a."b"@example.com (was <c@example.com>)',
                array('a."b"@example.com' => null)
            ),
            array(
                'News "Smith, J" <a@example.com> (Bob), b@example.com',
                array('a@example.com' => 'News "Smith, J"', 'b@example.com' => null)
            ),
            // The quotes and comments of the first entry aren't complete.
            array(
                '27" TVs <a@example.com>, "Smith: J" <b@example.com>;',
                array('a@example.com' => '27" TVs', 'b@example.com' => 'Smith: J')
            ),
            array(
                '27" TVs <a@example.com>, "Re: x; y" <b@example.com>',
                array('a@example.com' => '27" TVs', 'b@example.com' => 'Re: x; y')
            ),
            array(
                '27" TVs <a@example.com>, "Bob <b@example.com>" <b@example.com>',
                array('a@example.com' => '27" TVs', 'b@example.com' => 'Bob <b@example.com>')
            ),
            array(
                '27" TVs <a@example.com>, "b@example.com, Bob" <b@example.com>',
                array('a@example.com' => '27" TVs', 'b@example.com' => 'b@example.com, Bob')
            ),
            array(
                '27" TVs <a@example.com>, "32\\" TVs" <b@example.com>',
                array('a@example.com' => '27" TVs', 'b@example.com' => '32" TVs')
            ),
            array(
                'ACME: 27" TVs (Sales, EMEA) <a@example.com>',
                array('a@example.com' => 'ACME: 27" TVs (Sales, EMEA)')
            ),
            array(
                'News "Tips <a@example.com>',
                array('a@example.com' => 'News "Tips')
            ),
            // Groups without a semicolon at the end.
            array('undisclosed-recipients:', array()),
            array('Group: a@example.com, b@example.com', array())
        );
    }

    /**
     * @dataProvider colonInDisplayNameAfterGroupProvider
     */
    public function testParsingColonInDisplayNameAfterGroup($email)
    {
        $this->assertEquals(
            'Group: A <a@example.com>, b@example.com;, "ACME: News" <c@example.com>',
            strval($this->rfc822->parseAddressList($email))
        );
    }

    public function colonInDisplayNameAfterGroupProvider()
    {
        return array(
            array('Group: A <a@example.com>, b@example.com;, ACME: News <c@example.com>'),
            array('Group: A <a@example.com>, b@example.com; ACME: News <c@example.com>')
        );
    }

    public function testParsingAddressInQuotedPartOfDisplayName()
    {
        $addresses = $this->rfc822->parseAddressList(
            '"News <c@example.com>"ACME: Tips <a@example.com>'
        )->bare_addresses;

        $this->assertContains('a@example.com', $addresses);
        $this->assertNotContains('c@example.com', $addresses);
    }

    public function testParsingQuotesInGroupName()
    {
        $list = $this->rfc822->parseAddressList(
            'Team "A, B <c@example.com>": "a"@example.com (was <c@example.com>), News "C, D" <b@example.com>;'
        );

        $this->assertEquals('Team "A, B <c@example.com>"', $list[0]->groupname);
        $this->assertEquals(array('a@example.com', 'b@example.com'), $list->bare_addresses);
    }

    public function testParsingQuotesInGroupMember()
    {
        $list = $this->rfc822->parseAddressList(
            'Team: "Smith, J" <a@example.com>, b@[IPv6:2001:db8::1], 27" TVs <c@example.com>; '
                . 'ACME: News "Tips" <d@example.com>'
        );

        $this->assertEquals('Team', $list[0]->groupname);
        $this->assertCount(3, $list[0]->addresses);
        $this->assertContains('d@example.com', $list->bare_addresses);
    }

    public function testParsingGroupInNextListAfterColonInDisplayName()
    {
        $this->rfc822->parseAddressList('ACME: News <a@example.com>');

        $this->assertEquals(
            'Group: b@example.com;',
            strval($this->rfc822->parseAddressList('Group: b@example.com;'))
        );
    }

    /**
     * The time must not grow with the square of the length of the list.
     *
     * @dataProvider longListProvider
     */
    public function testParsingLongListPerformance($address)
    {
        $start = getrusage()['ru_utime.tv_sec'];
        $list = $this->rfc822->parseAddressList(str_repeat($address, 10000));

        $this->assertCount(10000, $list);
        $this->assertLessThan(5, getrusage()['ru_utime.tv_sec'] - $start);
    }

    public function longListProvider()
    {
        return array(
            array('ACME: News <a@example.com>, '),
            array('ACME: (News <a@example.com>, '),
            array('a@example.com; '),
            array('a@example.com '),
            array('"Smith, J" ')
        );
    }

    public function testParsingNameAndGroupAfterManyQuotedStrings()
    {
        $addresses = $this->rfc822->parseAddressList(
            str_repeat('"A" ', 1000) . ', "Bob" <b@example.com>, Group: c@example.com;'
        );

        $this->assertEquals('Bob <b@example.com>', strval($addresses[1000]));
        $this->assertEquals('Group: c@example.com;', strval($addresses[1001]));
    }

    public function testParsingBrokenGroupsPerformance()
    {
        $start = getrusage()['ru_utime.tv_sec'];
        $list = $this->rfc822->parseAddressList('a@example.com, ' . str_repeat('<; ":"', 60000));

        $this->assertEquals('a@example.com', strval($list[0]));
        $this->assertLessThan(5, getrusage()['ru_utime.tv_sec'] - $start);
    }

    public function testParsingGroupsWithCommentsPerformance()
    {
        $start = getrusage()['ru_utime.tv_sec'];
        $list = $this->rfc822->parseAddressList(
            '"A"' . str_repeat('(B)', 80000) . ':;' . str_repeat('"A"(B):;', 40000) . 'a@example.com'
        );

        $this->assertCount(1, $list);
        $this->assertLessThan(5, getrusage()['ru_utime.tv_sec'] - $start);
    }

    public function testParsingGroupAfterManyComments()
    {
        $list = $this->rfc822->parseAddressList(
            str_repeat('a@example.com (Bob) <a@example.com>, ', 1000) . 'Group: b@example.com;'
        );

        $this->assertEquals('Group: b@example.com;', strval($list[1000]));
    }

    /**
     * @dataProvider incompleteEntriesProvider
     */
    public function testParsingIncompleteEntriesPerformance($list)
    {
        $start = getrusage()['ru_utime.tv_sec'];
        $this->rfc822->parseAddressList($list);

        $this->assertLessThan(5, getrusage()['ru_utime.tv_sec'] - $start);
    }

    public function incompleteEntriesProvider()
    {
        return array(
            array(str_repeat('."b"', 40000)),
            array(str_repeat('a(b)@c ', 40000)),
            array(str_repeat('A:"x"<a@b>,)<(,', 30000)),
            array(str_repeat('A"x":<b;,', 30000)),
            array(str_repeat('A"x":<\\";,', 30000)),
            array(str_repeat('@', 200000)),
            array(str_repeat('@', 200000) . '[IPv6:')
        );
    }

    public function testParsingDisplayNameBeyondPcreLimit()
    {
        $name = 'ACME: ' . str_repeat('(', 1100000);

        $this->assertCount(0, $this->rfc822->parseAddressList($name . ' <a@example.com>'));
    }

    public function testParsingGroupAfterUnclosedCommentsInDisplayNames()
    {
        $list = str_repeat('ACME: (News <a@example.com>, ', 5);
        $group = 'Group: b@example.com;';

        $this->assertEquals(
            $group,
            strval($this->rfc822->parseAddressList($list . $group)[5])
        );
    }

    public function testParsingSimpleString()
    {
        $email = 'Test';

        $ob = $this->rfc822->parseAddressList($email);

        $this->assertEquals(
            1,
            count($ob)
        );

        $this->assertEquals(
            $email,
            $ob[0]->mailbox
        );

        $this->assertEquals(
            $email,
            (string)$ob[0]
        );
    }

    public function testParsingPersonalPartWithQuotes()
    {
        $email = '"Test \\"F-oo\\" Bar" <foo@example.com>';

        $ob = new Horde_Mail_Rfc822_Address($email);

        $this->assertEquals(
            '"Test \"F-oo\" Bar" <foo@example.com>',
            $ob->writeAddress()
        );

        $this->assertEquals(
            $email,
            $ob->writeAddress(true)
        );
    }

    public function testParsingPersonalPartWithCommas()
    {
        $email = "\"Foo, Bar\" <foo@example.com>";

        $ob = $this->rfc822->parseAddressList($email);

        $this->assertEquals(
            $email,
            $ob->writeAddress(true)
        );

        $ob = $this->rfc822->parseAddressList($email, array(
            'validate' => true
        ));

        $this->assertEquals(
            $email,
            $ob->writeAddress(true)
        );
    }

    public function testParseOfGroupObject()
    {
        $email = 'Test: foo@example.com, bar@example.com;';
        $ob = $this->rfc822->parseAddressList($email);
        $ob2 = $this->rfc822->parseAddressList($ob);

        $this->assertEquals(
            2,
            count($ob2)
        );
    }

    public function testDefaultDomain()
    {
        $address = 'foo@example2.com';
        $result = $this->rfc822->parseAddressList($address, array(
           'default_domain' => 'example.com'
        ));

        $this->assertEquals(
            'foo@example2.com',
            strval($result)
        );

        $address = 'foo';
        $result = $this->rfc822->parseAddressList($address, array(
           'default_domain' => 'example.com'
        ));

        $this->assertEquals(
            'foo@example.com',
            strval($result)
        );
    }

    /**
     * @dataProvider bareMailboxWithoutDefaultDomainProvider
     */
    public function testBareMailboxWithoutDefaultDomainWithoutValidating($addr)
    {
        $res = $this->rfc822->parseAddressList($addr, array(
            'default_domain' => null
        ));

        $this->assertEquals(
             'foo',
            $res[0]->mailbox
        );
        $this->assertNull($res[0]->host);
    }

    /**
     * @dataProvider bareMailboxWithoutDefaultDomainProvider
     */
    public function testBareMailboxWithoutDefaultDomainWhenValidating($addr)
    {
        try {
            $this->rfc822->parseAddressList($addr, array(
                'default_domain' => null,
                'validate' => true
            ));
            $this->fail('An expected exception was not raised.');
        } catch (Horde_Mail_Exception $e) {}
    }

    public function bareMailboxWithoutDefaultDomainProvider()
    {
        return array(
            array('foo'),
            array('foo@')
        );
    }

    public function testRfc822IsAtextWithEmptyStringAndFalse()
    {
        /* Test that empty string and false both result in ord value of 0
         * without unintended PHP type juggling. */
        $reflection = new ReflectionClass($this->rfc822);
        $method = $reflection->getMethod('_rfc822IsAtext');
        $method->setAccessible(true);

        /* Initialize _params if not already set. */
        $paramsProperty = $reflection->getProperty('_params');
        $paramsProperty->setAccessible(true);
        if (empty($paramsProperty->getValue($this->rfc822))) {
            $paramsProperty->setValue($this->rfc822, array('validate' => false));
        }

        /* Empty string should evaluate to ord 0. */
        $result = $method->invoke($this->rfc822, '', null);
        $this->assertEquals(0, $result);

        /* False should also evaluate to ord 0. */
        $result = $method->invoke($this->rfc822, false, null);
        $this->assertEquals(0, $result);

        /* The string '0' should NOT be treated as empty (loose comparison would). */
        $result = $method->invoke($this->rfc822, '0', null);
        $this->assertNotEquals(0, $result);

        /* A normal character should work as expected. */
        $result = $method->invoke($this->rfc822, 'A', null);
        $this->assertEquals(ord('A'), $result);
    }

}
