<?php

declare(strict_types=1);

namespace ThunayAuditTrailMonitor\Tests\Unit\Application;

use PHPUnit\Framework\TestCase;
use ThunayAuditTrailMonitor\Application\Services\RoleChangeDetector;

final class RoleChangeDetectorTest extends TestCase
{
    private RoleChangeDetector $detector;

    protected function setUp(): void
    {
        $this->detector = new RoleChangeDetector();
    }

    public function testReturnsNoChangesWhenSnapshotsAreEqual(): void
    {
        $roles = array(
            'author' => array(
                'name'         => 'Author',
                'capabilities' => array( 'read' => true, 'edit_posts' => true ),
            ),
        );

        self::assertSame( array(), $this->detector->detect( $roles, $roles ) );
    }

    public function testDetectsCreatedRole(): void
    {
        $new = array(
            'custom_author' => array(
                'name'         => 'Custom Author',
                'capabilities' => array( 'read' => true, 'edit_posts' => true ),
            ),
        );

        $changes = $this->detector->detect( array(), $new );

        self::assertCount( 1, $changes );
        self::assertSame( RoleChangeDetector::ACTION_CREATED, $changes[0]['action'] );
        self::assertSame( 'custom_author', $changes[0]['slug'] );
        self::assertSame( 'Custom Author', $changes[0]['name'] );
        self::assertSame( array( 'read' => true, 'edit_posts' => true ), $changes[0]['capabilities'] );
        self::assertSame( array(), $changes[0]['before'] );
        self::assertSame( array(), $changes[0]['after'] );
    }

    public function testDetectsDeletedRole(): void
    {
        $old = array(
            'custom_author' => array(
                'name'         => 'Custom Author',
                'capabilities' => array( 'read' => true ),
            ),
        );

        $changes = $this->detector->detect( $old, array() );

        self::assertCount( 1, $changes );
        self::assertSame( RoleChangeDetector::ACTION_DELETED, $changes[0]['action'] );
        self::assertSame( 'custom_author', $changes[0]['slug'] );
        self::assertSame( 'Custom Author', $changes[0]['name'] );
        self::assertSame( array( 'read' => true ), $changes[0]['capabilities'] );
    }

    public function testDetectsRenamedRole(): void
    {
        $old = array(
            'author' => array(
                'name'         => 'Author',
                'capabilities' => array( 'read' => true ),
            ),
        );
        $new = array(
            'author' => array(
                'name'         => 'Writer',
                'capabilities' => array( 'read' => true ),
            ),
        );

        $changes = $this->detector->detect( $old, $new );

        self::assertCount( 1, $changes );
        self::assertSame( RoleChangeDetector::ACTION_UPDATED, $changes[0]['action'] );
        self::assertSame( array( 'name' => 'Author' ), $changes[0]['before'] );
        self::assertSame( array( 'name' => 'Writer' ), $changes[0]['after'] );
    }

    public function testDetectsCapabilityChanges(): void
    {
        $old = array(
            'author' => array(
                'name'         => 'Author',
                'capabilities' => array(
                    'read'          => true,
                    'edit_posts'    => true,
                    'publish_posts' => false,
                ),
            ),
        );
        $new = array(
            'author' => array(
                'name'         => 'Author',
                'capabilities' => array(
                    'read'         => true,
                    'edit_posts'   => false,
                    'upload_files' => true,
                ),
            ),
        );

        $changes = $this->detector->detect( $old, $new );

        self::assertCount( 1, $changes );
        self::assertSame( RoleChangeDetector::ACTION_UPDATED, $changes[0]['action'] );
        self::assertSame(
            array(
                'capability:edit_posts'    => true,
                'capability:publish_posts' => false,
                'capability:upload_files'  => null,
            ),
            $changes[0]['before']
        );
        self::assertSame(
            array(
                'capability:edit_posts'    => false,
                'capability:publish_posts' => null,
                'capability:upload_files'  => true,
            ),
            $changes[0]['after']
        );
    }

    public function testDetectsMultipleChangesAtOnce(): void
    {
        $old = array(
            'author' => array(
                'name'         => 'Author',
                'capabilities' => array( 'read' => true ),
            ),
            'editor' => array(
                'name'         => 'Editor',
                'capabilities' => array( 'read' => true, 'edit_others_posts' => true ),
            ),
        );
        $new = array(
            'author' => array(
                'name'         => 'Author',
                'capabilities' => array( 'read' => true, 'edit_posts' => true ),
            ),
            'custom_author' => array(
                'name'         => 'Custom Author',
                'capabilities' => array( 'read' => true ),
            ),
        );

        $changes = $this->detector->detect( $old, $new );

        self::assertCount( 3, $changes );
        self::assertSame( RoleChangeDetector::ACTION_UPDATED, $changes[0]['action'] );
        self::assertSame( 'author', $changes[0]['slug'] );
        self::assertSame( RoleChangeDetector::ACTION_CREATED, $changes[1]['action'] );
        self::assertSame( 'custom_author', $changes[1]['slug'] );
        self::assertSame( RoleChangeDetector::ACTION_DELETED, $changes[2]['action'] );
        self::assertSame( 'editor', $changes[2]['slug'] );
    }

    public function testIgnoresMalformedRoleData(): void
    {
        $old = array( 'broken' => 'not-an-array' );
        $new = array(
            'broken' => array(
                'name'         => 'Fixed',
                'capabilities' => array( 'read' => true ),
            ),
        );

        $changes = $this->detector->detect( $old, $new );

        self::assertCount( 1, $changes );
        self::assertSame( RoleChangeDetector::ACTION_UPDATED, $changes[0]['action'] );
        self::assertSame(
            array(
                'name'            => '',
                'capability:read' => null,
            ),
            $changes[0]['before']
        );
        self::assertSame(
            array(
                'name'            => 'Fixed',
                'capability:read' => true,
            ),
            $changes[0]['after']
        );
    }
}
